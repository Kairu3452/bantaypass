<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AuditChainTest extends TestCase
{
    use RefreshDatabase;

    private function makeEntries(): void
    {
        $staff = $this->guard();
        $product = Product::factory()->create(['stock_quantity' => 10]);
        for ($i = 0; $i < 4; $i++) {
            $this->actingAs($staff)->post('/sales', ['product_id' => $product->id, 'quantity' => 1]);
        }
    }

    public function test_untouched_chain_verifies(): void
    {
        $this->makeEntries();

        $result = app(AuditLogger::class)->verify();

        $this->assertTrue($result['ok']);
        $this->assertSame(AuditLog::count(), $result['checked']);
    }

    public function test_edited_row_is_detected_and_located(): void
    {
        $this->makeEntries();
        $target = AuditLog::orderBy('id')->skip(1)->first();
        DB::table('audit_logs')->where('id', $target->id)->update(['actor' => 'someone-else']);

        $result = app(AuditLogger::class)->verify();

        $this->assertFalse($result['ok']);
        $this->assertSame($target->id, $result['broken_id']);
        $this->assertStringContainsString('edited', $result['reason']);
    }

    public function test_deleted_row_is_detected(): void
    {
        $this->makeEntries();
        $ids = AuditLog::orderBy('id')->pluck('id');
        DB::table('audit_logs')->where('id', $ids[1])->delete();

        $result = app(AuditLogger::class)->verify();

        $this->assertFalse($result['ok']);
        $this->assertSame($ids[2], $result['broken_id']);
    }

    public function test_model_refuses_to_change_history(): void
    {
        $this->makeEntries();

        $this->expectException(LogicException::class);
        AuditLog::first()->update(['action' => 'nothing.happened']);
    }

    public function test_admin_runs_the_integrity_check_and_downloads_a_signed_checkpoint(): void
    {
        $admin = $this->admin();
        $this->makeEntries();

        $this->actingAs($admin)->post('/audit-log/verify')->assertRedirect('/audit-log')->assertSessionHas('integrity.ok', true);

        $response = $this->actingAs($admin)->get('/audit-log/checkpoint')->assertOk();
        $checkpoint = json_decode($response->getContent(), true);
        $statement = json_encode(array_intersect_key($checkpoint, array_flip(['property', 'last_entry_id', 'head_hash', 'signed_at', 'key_fingerprint'])), JSON_UNESCAPED_SLASHES);

        $this->assertTrue(sodium_crypto_sign_verify_detached(
            base64_decode($checkpoint['signature']), $statement, base64_decode($checkpoint['public_key'])
        ));
    }
}
