<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\ImagePreparer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pass type (product) management. Admin only (see routes/web.php).
 */
class ProductController extends Controller
{
    public function __construct(
        private ImagePreparer $images,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $showArchived = $request->query('view') === 'archived';
        $search = trim((string) $request->query('q'));

        $products = Product::query()
            ->when($showArchived, fn ($q) => $q->onlyTrashed())
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->withCount('sales')
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        return view('products.index', compact('products', 'showArchived', 'search'));
    }

    public function create(): View
    {
        return view('products.create', ['product' => new Product(['validity_hours' => 24, 'stock_quantity' => 0])]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        }

        $product = Product::create($data);
        $this->audit->record('product.created', $product, $this->summary($product));

        return redirect()->route('products.index')->with('status', "Pass type \"{$product->name}\" added.");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', compact('product'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $oldImage = $product->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $product->fill($data);
        $changes = array_keys($product->getDirty());
        $product->save();

        if ($oldImage && $oldImage !== $product->image) {
            $this->images->delete($oldImage);
        }

        $this->audit->record('product.updated', $product, ['changed' => $changes] + $this->summary($product));

        return redirect()->route('products.index')->with('status', "Pass type \"{$product->name}\" updated.");
    }

    /**
     * Archive (soft delete). Past sales keep pointing to the pass type.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        $this->audit->record('product.archived', $product, ['name' => $product->name]);

        return redirect()->route('products.index')->with('status', "Pass type \"{$product->name}\" archived. It no longer appears on Record Sale.");
    }

    public function restore(int $product): RedirectResponse
    {
        $model = Product::onlyTrashed()->findOrFail($product);
        $model->restore();
        $this->audit->record('product.restored', $model, ['name' => $model->name]);

        return redirect()->route('products.index')->with('status', "Pass type \"{$model->name}\" restored.");
    }

    private function storeImage(ProductRequest $request): string
    {
        $size = config('bantaypass.images.product');

        return $this->images->store($request->file('image'), 'products', $size['width'], $size['height']);
    }

    private function summary(Product $product): array
    {
        return [
            'name' => $product->name,
            'price' => $product->price,
            'stock' => $product->stock_quantity,
            'validity_hours' => $product->validity_hours,
        ];
    }
}
