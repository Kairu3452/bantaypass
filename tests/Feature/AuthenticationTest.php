<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public static function protectedPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'products' => ['/products'],
            'add product' => ['/products/create'],
            'customers' => ['/customers'],
            'staff' => ['/users'],
            'record sale' => ['/sales/create'],
            'sales history' => ['/sales'],
            'checkpoint' => ['/checkpoint'],
            'audit log' => ['/audit-log'],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_guests_are_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public function test_guest_cannot_post_a_sale(): void
    {
        $this->post('/sales', ['product_id' => 1, 'quantity' => 1])->assertRedirect('/login');
    }

    public function test_staff_can_sign_in_with_username(): void
    {
        $user = User::factory()->create(['username' => 'jose', 'password' => 'Secret123']);

        $this->post('/login', ['username' => 'jose', 'password' => 'Secret123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        User::factory()->create(['username' => 'jose', 'password' => 'Secret123']);

        $this->from('/login')->post('/login', ['username' => 'jose', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
    }

    public function test_account_locks_after_five_failed_attempts(): void
    {
        User::factory()->create(['username' => 'jose', 'password' => 'Secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'jose', 'password' => 'wrong']);
        }

        $response = $this->post('/login', ['username' => 'jose', 'password' => 'Secret123']);

        $response->assertSessionHasErrors('username');
        $this->assertStringContainsString('Too many failed sign-ins', session('errors')->first('username'));
        $this->assertGuest();
        $this->assertSame(1, AuditLog::where('action', 'auth.locked')->count());
    }

    public function test_staff_can_sign_out(): void
    {
        $this->actingAs($this->guard())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guard_cannot_open_admin_pages(): void
    {
        $guard = $this->guard();

        foreach (['/products', '/users', '/audit-log', '/users/create'] as $url) {
            $this->actingAs($guard)->get($url)->assertForbidden();
        }
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }
}
