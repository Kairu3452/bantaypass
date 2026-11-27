<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Pass;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_sale_decreases_stock_and_issues_a_pass(): void
    {
        $guard = $this->guard();
        $product = Product::factory()->create(['price' => '50.00', 'stock_quantity' => 10]);
        $customer = Customer::factory()->create();

        $response = $this->actingAs($guard)->post('/sales', [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 3,
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect("/sales/{$sale->id}");

        $this->assertSame(7, $product->refresh()->stock_quantity);
        $this->assertSame(3, $sale->quantity);
        $this->assertSame('150.00', $sale->total_price);
        $this->assertSame('50.00', $sale->unit_price);
        $this->assertSame($guard->id, $sale->sold_by);
        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame(Pass::ACTIVE, $sale->pass->status);
        $this->assertSame(3, $sale->pass->admits);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.recorded', 'subject_id' => $sale->id]);
    }

    public function test_customer_is_optional(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);

        $this->actingAs($this->guard())->post('/sales', ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

        $this->assertNull(Sale::first()->customer_id);
    }

    public function test_sale_over_stock_is_rejected_with_clear_message(): void
    {
        $product = Product::factory()->create(['name' => 'Event Hall Guest Pass', 'stock_quantity' => 2]);

        $response = $this->actingAs($this->guard())
            ->from('/sales/create')
            ->post('/sales', ['product_id' => $product->id, 'quantity' => 3]);

        $response->assertRedirect('/sales/create')->assertSessionHasErrors([
            'quantity' => 'Not enough stock: only 2 slots of "Event Hall Guest Pass" left, but 3 were requested. Lower the quantity or restock the pass type.',
        ]);
        $this->assertSame(2, $product->refresh()->stock_quantity);
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Pass::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.rejected']);
    }

    public function test_selling_the_exact_remaining_stock_is_allowed_then_blocked(): void
    {
        $guard = $this->guard();
        $product = Product::factory()->create(['stock_quantity' => 2]);

        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->assertSame(0, $product->refresh()->stock_quantity);

        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertSame(0, $product->refresh()->stock_quantity);
    }

    public function test_quantity_and_ids_are_validated(): void
    {
        $product = Product::factory()->create();
        $archived = Product::factory()->create();
        $archived->delete();
        $guard = $this->guard();

        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'quantity' => 1.5])->assertSessionHasErrors('quantity');
        $this->actingAs($guard)->post('/sales', ['product_id' => 999, 'quantity' => 1])->assertSessionHasErrors('product_id');
        $this->actingAs($guard)->post('/sales', ['product_id' => $archived->id, 'quantity' => 1])->assertSessionHasErrors('product_id');
        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'customer_id' => 999, 'quantity' => 1])->assertSessionHasErrors('customer_id');
        $this->assertSame(0, Sale::count());
    }

    public function test_sales_history_lists_product_customer_staff_quantity_total_and_date(): void
    {
        $guard = $this->guard();
        $product = Product::factory()->create(['name' => 'Pool Guest Pass', 'price' => 120]);
        $customer = Customer::factory()->create(['full_name' => 'Grace Tan']);
        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'customer_id' => $customer->id, 'quantity' => 2]);
        $this->actingAs($guard)->post('/sales', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($guard)->get('/sales')
            ->assertOk()
            ->assertSee('Pool Guest Pass')
            ->assertSee('Grace Tan')
            ->assertSee('Walk-in')
            ->assertSee($guard->full_name)
            ->assertSee('₱240.00', false)
            ->assertSee(now()->format('M j, Y'));
    }

    public function test_receipt_shows_signed_pass(): void
    {
        $guard = $this->guard();
        $this->actingAs($guard)->post('/sales', ['product_id' => Product::factory()->create()->id, 'quantity' => 1]);
        $sale = Sale::first();

        $this->actingAs($guard)->get("/sales/{$sale->id}")->assertOk()->assertSee($sale->pass->token());
    }
}
