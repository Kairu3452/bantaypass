<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FaceTemplate;
use App\Models\Pass;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaceVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function descriptor(float $base): array
    {
        return array_map(fn ($i) => round(sin($i + $base) * 0.1, 6), range(0, 127));
    }

    public function test_enrollment_needs_consent_and_stores_only_encrypted_numbers(): void
    {
        $guard = $this->guard();
        $customer = Customer::factory()->create();
        $url = "/customers/{$customer->id}/face";

        $this->actingAs($guard)->postJson($url, ['descriptor' => $this->descriptor(1), 'liveness' => true])
            ->assertStatus(422)->assertJsonValidationErrors(['consent', 'adult']);

        $this->actingAs($guard)->postJson($url, ['descriptor' => [1, 2, 3], 'liveness' => true, 'consent' => true, 'adult' => true])
            ->assertStatus(422)->assertJsonValidationErrors('descriptor');

        $this->actingAs($guard)->postJson($url, ['descriptor' => $this->descriptor(1), 'liveness' => true, 'consent' => true, 'adult' => true])
            ->assertOk()->assertJson(['ok' => true]);

        $raw = DB::table('face_templates')->value('descriptor');
        $this->assertStringNotContainsString('0.084147', $raw); // not stored in plain text
        $this->assertCount(128, FaceTemplate::first()->descriptor);
    }

    public function test_one_to_one_match_allows_face_check_in(): void
    {
        $guard = $this->guard();
        $customer = Customer::factory()->create();
        FaceTemplate::create(['customer_id' => $customer->id, 'descriptor' => $this->descriptor(1), 'consented_at' => now(), 'enrolled_by' => $guard->id]);
        $this->actingAs($guard)->post('/sales', ['product_id' => Product::factory()->create()->id, 'customer_id' => $customer->id, 'quantity' => 1]);
        $pass = Sale::first()->pass;

        $this->actingAs($guard)->post('/checkpoint/verify', ['token' => $pass->token()]);

        $this->actingAs($guard)->postJson("/checkpoint/passes/{$pass->id}/face", ['descriptor' => $this->descriptor(1.02), 'liveness' => true])
            ->assertOk()->assertJson(['match' => true]);

        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'face_match'])->assertRedirect('/checkpoint');
        $this->assertSame('face_match', $pass->refresh()->verification_method);
    }

    public function test_different_face_does_not_match_and_cannot_check_in_by_face(): void
    {
        $guard = $this->guard();
        $customer = Customer::factory()->create();
        FaceTemplate::create(['customer_id' => $customer->id, 'descriptor' => $this->descriptor(1), 'consented_at' => now(), 'enrolled_by' => $guard->id]);
        $this->actingAs($guard)->post('/sales', ['product_id' => Product::factory()->create()->id, 'customer_id' => $customer->id, 'quantity' => 1]);
        $pass = Sale::first()->pass;
        $this->actingAs($guard)->post('/checkpoint/verify', ['token' => $pass->token()]);

        $this->actingAs($guard)->postJson("/checkpoint/passes/{$pass->id}/face", ['descriptor' => $this->descriptor(4), 'liveness' => true])
            ->assertOk()->assertJson(['match' => false]);

        $this->actingAs($guard)->post('/checkpoint/check-in', ['method' => 'face_match'])->assertSessionHas('error');
        $this->assertSame(Pass::ACTIVE, $pass->refresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'face.no_match']);
    }

    public function test_face_check_is_refused_for_visitors_without_a_template(): void
    {
        $guard = $this->guard();
        $this->actingAs($guard)->post('/sales', ['product_id' => Product::factory()->create()->id, 'quantity' => 1]);
        $pass = Sale::first()->pass;

        $this->actingAs($guard)->postJson("/checkpoint/passes/{$pass->id}/face", ['descriptor' => $this->descriptor(1), 'liveness' => true])
            ->assertStatus(422);
    }

    public function test_withdrawing_consent_deletes_the_template(): void
    {
        $guard = $this->guard();
        $customer = Customer::factory()->create();
        FaceTemplate::create(['customer_id' => $customer->id, 'descriptor' => $this->descriptor(1), 'consented_at' => now(), 'enrolled_by' => $guard->id]);

        $this->actingAs($guard)->delete("/customers/{$customer->id}/face")->assertSessionHas('status');

        $this->assertSame(0, FaceTemplate::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'face.withdrawn']);
    }
}
