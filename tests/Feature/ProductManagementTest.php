<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_lists_products(): void
    {
        $product = Product::factory()->create(['name' => 'Guest Day Pass']);

        $this->actingAs($this->admin())->get('/products')->assertOk()->assertSee('Guest Day Pass');
    }

    public function test_admin_adds_product_with_image_prepared_for_display(): void
    {
        $response = $this->actingAs($this->admin())->post('/products', [
            'name' => 'Pool Guest Pass',
            'price' => '120.00',
            'stock_quantity' => 15,
            'validity_hours' => 6,
            'image' => UploadedFile::fake()->image('pool photo.jpg', 1600, 1200),
        ]);

        $response->assertRedirect('/products');
        $product = Product::firstWhere('name', 'Pool Guest Pass');
        $this->assertNotNull($product);
        $this->assertSame(15, $product->stock_quantity);

        // Stored under a random name, re-encoded, and resized to 640x480.
        $this->assertMatchesRegularExpression('#^products/[0-9a-f-]{36}\.(webp|jpg)$#', $product->image);
        Storage::disk('public')->assertExists($product->image);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($product->image));
        $this->assertSame([640, 480], [$width, $height]);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/products', [
            'name' => 'Bad Upload',
            'price' => 10,
            'stock_quantity' => 1,
            'validity_hours' => 1,
            'image' => UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php system($_GET["c"]); ?>'),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Bad Upload']);
    }

    public function test_tiny_or_oversized_images_are_rejected(): void
    {
        $admin = $this->admin();
        $base = ['name' => 'Tiny', 'price' => 10, 'stock_quantity' => 1, 'validity_hours' => 1];

        $this->actingAs($admin)->post('/products', $base + ['image' => UploadedFile::fake()->image('a.png', 50, 50)])
            ->assertSessionHasErrors('image');
        $this->actingAs($admin)->post('/products', $base + ['image' => UploadedFile::fake()->image('b.jpg', 800, 600)->size(3000)])
            ->assertSessionHasErrors('image');
    }

    public function test_product_fields_are_validated(): void
    {
        $this->actingAs($this->admin())->post('/products', [
            'name' => '',
            'price' => -5,
            'stock_quantity' => 2.5,
            'validity_hours' => 0,
        ])->assertSessionHasErrors(['name', 'price', 'stock_quantity', 'validity_hours']);
    }

    public function test_admin_edits_product_and_old_image_is_removed(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/products', [
            'name' => 'Visitor Parking', 'price' => 60, 'stock_quantity' => 5, 'validity_hours' => 4,
            'image' => UploadedFile::fake()->image('one.jpg', 800, 600),
        ]);
        $product = Product::firstWhere('name', 'Visitor Parking');
        $old = $product->image;

        $this->actingAs($admin)->put("/products/{$product->id}", [
            'name' => 'Visitor Parking (4 hours)', 'price' => 75, 'stock_quantity' => 12, 'validity_hours' => 4,
            'image' => UploadedFile::fake()->image('two.png', 800, 600),
        ])->assertRedirect('/products');

        $product->refresh();
        $this->assertSame('Visitor Parking (4 hours)', $product->name);
        $this->assertSame('75.00', $product->price);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_archive_keeps_past_sales_and_hides_product_from_record_sale(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create(['name' => 'Old Pass Type']);
        $this->actingAs($admin)->post('/sales', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($admin)->delete("/products/{$product->id}")->assertRedirect('/products');

        $this->assertSoftDeleted($product);
        $this->assertSame(1, Sale::count());
        $this->actingAs($admin)->get('/sales/create')->assertDontSee('Old Pass Type —');
        $this->actingAs($admin)->get('/sales')->assertSee('Old Pass Type');

        $this->actingAs($admin)->patch("/products/{$product->id}/restore")->assertRedirect('/products');
        $this->assertNotSoftDeleted($product);
    }
}
