<?php

namespace Tests\Feature;

use App\Models\Pass;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckpointTest extends TestCase
{
    use RefreshDatabase;

    private function issuePass(User $staff, int $hours = 12): Pass
    {
        $product = Product::factory()->create(['validity_hours' => $hours]);
        $this->actingAs($staff)->post('/sales', ['product_id' => $product->id, 'quantity' => 2]);

        return Sale::latest('id')->first()->pass;
    }

    private function verify(User $staff, string $token)
    {
        $this->actingAs($staff)->post('/checkpoint/verify', ['token' => $token])->assertRedirect('/checkpoint/result');

        return $this->actingAs($staff)->get('/checkpoint/result');
    }

    public function test_valid_pass_checks_in_once_then_is_rejected_as_used(): void
    {
        $guard = $this->guard();
        $pass = $this->issuePass($guard);

        $this->verify($guard, $pass->token())->assertSee('Valid pass');
        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'id_sighted', 'id_sighted' => '1'])
            ->assertRedirect('/checkpoint');

        $pass->refresh();
        $this->assertSame(Pass::CHECKED_IN, $pass->status);
        $this->assertSame('id_sighted', $pass->verification_method);

        // Replay of the same QR (shared screenshot)
        $this->verify($guard, $pass->token())->assertSee('Already used');
    }

    public function test_check_in_requires_the_id_sighting_confirmation(): void
    {
        $guard = $this->guard();
        $this->verify($guard, $this->issuePass($guard)->token());

        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'id_sighted'])->assertSessionHasErrors('id_sighted');
        $this->assertSame(0, Pass::where('status', Pass::CHECKED_IN)->count());
    }

    public function test_altered_pass_fails_the_signature_check(): void
    {
        $guard = $this->guard();
        $pass = $this->issuePass($guard);
        [$prefix, $claims, $signature] = explode('.', $pass->token());

        $data = json_decode(base64_decode(strtr($claims, '-_', '+/')), true);
        $data['n'] = 10; // try to admit 10 people instead of 2
        $forged = $prefix.'.'.rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=').'.'.$signature;

        $this->verify($guard, $forged)->assertSee('Forged or altered pass');
        $this->assertDatabaseHas('audit_logs', ['action' => 'pass.rejected']);
    }

    public function test_pass_signed_with_another_key_is_rejected(): void
    {
        $guard = $this->guard();
        $pass = $this->issuePass($guard);
        $claims = explode('.', $pass->token())[1];
        $json = base64_decode(strtr($claims, '-_', '+/'));
        $attackerKey = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        $sig = rtrim(strtr(base64_encode(sodium_crypto_sign_detached($json, $attackerKey)), '+/', '-_'), '=');

        $this->verify($guard, "BP1.{$claims}.{$sig}")->assertSee('Forged or altered pass');
    }

    public function test_garbage_and_expired_and_revoked_passes_are_rejected(): void
    {
        $guard = $this->guard();

        $this->verify($guard, 'https://example.com/not-a-pass')->assertSee('Not a BantayPass code');

        $expiring = $this->issuePass($guard, 1);
        $this->travel(2)->hours();
        $this->verify($guard, $expiring->token())->assertSee('Pass expired');
        $this->travelBack();

        $revoked = $this->issuePass($guard);
        $this->actingAs($guard)->post("/checkpoint/passes/{$revoked->id}/revoke", ['reason' => 'Resident cancelled']);
        $this->verify($guard, $revoked->token())->assertSee('This pass was revoked');
    }

    public function test_check_in_without_a_verified_pass_in_session_is_refused(): void
    {
        $guard = $this->guard();
        $this->issuePass($guard);

        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'id_sighted', 'id_sighted' => '1'])
            ->assertRedirect('/checkpoint/result');
        $this->assertSame(0, Pass::where('status', Pass::CHECKED_IN)->count());
    }

    public function test_check_out_closes_the_visit(): void
    {
        $guard = $this->guard();
        $pass = $this->issuePass($guard);
        $this->verify($guard, $pass->token());
        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'id_sighted', 'id_sighted' => '1']);

        $this->actingAs($guard)->get('/checkpoint')->assertSee(strtoupper(substr($pass->pass_code, 0, 8)));
        $this->actingAs($guard)->post("/checkpoint/passes/{$pass->id}/check-out")->assertSessionHas('status');

        $this->assertSame(Pass::CHECKED_OUT, $pass->refresh()->status);
        $this->assertNotNull($pass->checked_out_at);
    }
}
