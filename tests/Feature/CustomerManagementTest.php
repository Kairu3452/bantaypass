<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FaceTemplate;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_registers_a_visitor(): void
    {
        $this->actingAs($this->guard())->post('/customers', [
            'full_name' => '  Liza   Mercado ',
            'email' => 'LIZA@Example.com',
            'phone' => '0917 123 4567',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'full_name' => 'Liza Mercado',
            'email' => 'liza@example.com',
            'phone' => '09171234567',
        ]);
    }

    public function test_visitor_input_is_validated(): void
    {
        Customer::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->guard())->post('/customers', [
            'full_name' => '<script>alert(1)</script>',
            'email' => 'taken@example.com',
            'phone' => '12345',
        ])->assertSessionHasErrors(['full_name', 'email', 'phone']);
    }

    public function test_guard_sees_masked_contacts_admin_sees_full(): void
    {
        Customer::factory()->create(['email' => 'grace.tan@example.com', 'phone' => '09191234503']);

        $this->actingAs($this->guard())->get('/customers')
            ->assertOk()->assertDontSee('grace.tan@example.com')->assertSee('••••4503');

        $this->actingAs($this->admin())->get('/customers')
            ->assertOk()->assertSee('grace.tan@example.com');
    }

    public function test_admin_updates_a_visitor(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin())->put("/customers/{$customer->id}", [
            'full_name' => 'Grace Tan', 'email' => 'grace@example.com', 'phone' => '',
        ])->assertRedirect("/customers/{$customer->id}");

        $this->assertSame('Grace Tan', $customer->refresh()->full_name);
        $this->assertNull($customer->phone);
    }

    public function test_guard_cannot_edit_or_delete_visitors(): void
    {
        $customer = Customer::factory()->create();
        $guard = $this->guard();

        $this->actingAs($guard)->get("/customers/{$customer->id}/edit")->assertForbidden();
        $this->actingAs($guard)->delete("/customers/{$customer->id}")->assertForbidden();
    }

    public function test_deleting_a_visitor_keeps_sales_and_erases_face_template(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $this->actingAs($admin)->post('/sales', ['product_id' => $product->id, 'customer_id' => $customer->id, 'quantity' => 1]);
        FaceTemplate::create(['customer_id' => $customer->id, 'descriptor' => array_fill(0, 128, 0.1), 'consented_at' => now(), 'enrolled_by' => $admin->id]);

        $this->actingAs($admin)->delete("/customers/{$customer->id}")->assertRedirect('/customers');

        $this->assertModelMissing($customer);
        $this->assertSame(0, FaceTemplate::count());
        $this->assertNull(Sale::first()->customer_id);
    }
}
