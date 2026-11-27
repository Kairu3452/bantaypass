<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_creates_staff_with_hashed_password_and_avatar(): void
    {
        $this->actingAs($this->admin())->post('/users', [
            'username' => 'Ana.DelaCruz',
            'full_name' => 'Ana Dela Cruz',
            'role' => 'guard',
            'password' => 'NightShift2026',
            'password_confirmation' => 'NightShift2026',
            'avatar' => UploadedFile::fake()->image('me.png', 600, 900),
        ])->assertRedirect('/users');

        $user = User::firstWhere('username', 'ana.delacruz');
        $this->assertNotNull($user);
        $this->assertNotSame('NightShift2026', $user->password);
        $this->assertTrue(Hash::check('NightShift2026', $user->password));
        $this->assertStringStartsWith('$2y$', $user->password);

        Storage::disk('public')->assertExists($user->avatar);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($user->avatar));
        $this->assertSame([256, 256], [$w, $h]);
    }

    public function test_weak_or_mismatched_passwords_are_rejected(): void
    {
        $admin = $this->admin();
        $base = ['username' => 'weak', 'full_name' => 'Weak Pass', 'role' => 'guard'];

        $this->actingAs($admin)->post('/users', $base + ['password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/users', $base + ['password' => 'Strong2026', 'password_confirmation' => 'Other2026'])
            ->assertSessionHasErrors('password');
    }

    public function test_usernames_must_be_unique(): void
    {
        $admin = $this->admin();
        User::factory()->create(['username' => 'jose']);

        $this->actingAs($admin)->post('/users', [
            'username' => 'jose', 'full_name' => 'Jose Two', 'role' => 'guard',
            'password' => 'Strong2026', 'password_confirmation' => 'Strong2026',
        ])->assertSessionHasErrors('username');
    }

    public function test_blank_password_on_edit_keeps_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'Original2026']);
        $hash = $user->password;

        $this->actingAs($this->admin())->put("/users/{$user->id}", [
            'username' => $user->username, 'full_name' => 'Renamed Person', 'role' => 'guard', 'password' => '',
        ])->assertRedirect('/users');

        $this->assertSame($hash, $user->refresh()->password);
        $this->assertSame('Renamed Person', $user->full_name);
    }

    public function test_admin_cannot_delete_self_or_staff_with_sales(): void
    {
        $admin = $this->admin();
        $seller = $this->guard();
        $this->actingAs($seller)->post('/sales', ['product_id' => Product::factory()->create()->id, 'quantity' => 1]);

        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/users/{$seller->id}")->assertSessionHas('error');
        $this->assertModelExists($admin);
        $this->assertModelExists($seller);
    }

    public function test_admin_deletes_staff_without_sales(): void
    {
        $user = $this->guard();

        $this->actingAs($this->admin())->delete("/users/{$user->id}")->assertRedirect('/users');
        $this->assertModelMissing($user);
    }
}
