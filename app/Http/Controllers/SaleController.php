<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\SaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(
        private SaleService $sales,
        private AuditLogger $audit,
    ) {}

    /**
     * Sales History.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'product' => ['nullable', 'integer'],
            'staff' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Sale::query()
            ->with(['product', 'customer', 'seller', 'pass'])
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->when($filters['product'] ?? null, fn ($q, $id) => $q->where('product_id', $id))
            ->when($filters['staff'] ?? null, fn ($q, $id) => $q->where('sold_by', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$term}%")));

        $totals = (clone $query)->toBase()->selectRaw('COUNT(*) as count, COALESCE(SUM(quantity),0) as units, COALESCE(SUM(total_price),0) as revenue')->first();

        return view('sales.index', [
            'sales' => $query->latest('id')->paginate(12)->withQueryString(),
            'totals' => $totals,
            'filters' => $filters,
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'name']),
            'staff' => User::orderBy('full_name')->get(['id', 'full_name']),
        ]);
    }

    /**
     * Record Sale page.
     */
    public function create(Request $request): View
    {
        return view('sales.create', [
            'products' => Product::orderBy('name')->get(),
            'customers' => Customer::orderBy('full_name')->get(['id', 'full_name', 'email']),
            'selectedProduct' => $request->integer('product') ?: null,
            'selectedCustomer' => $request->integer('customer') ?: null,
        ]);
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $sale = $this->sales->record(
                (int) $data['product_id'],
                isset($data['customer_id']) ? (int) $data['customer_id'] : null,
                (int) $data['quantity'],
                $request->user(),
            );
        } catch (InsufficientStockException $e) {
            $this->audit->record('sale.rejected', $e->product, [
                'reason' => 'insufficient_stock',
                'requested' => $e->requested,
                'available' => $e->product->stock_quantity,
            ]);

            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()->route('sales.show', $sale)
            ->with('status', "Sale #{$sale->id} recorded. {$sale->quantity} slot(s) deducted from \"{$sale->product->name}\". Signed pass issued.");
    }

    /**
     * Receipt with the signed QR pass.
     */
    public function show(Sale $sale): View
    {
        $sale->load(['product', 'customer', 'seller', 'pass.checkedInBy', 'pass.checkedOutBy', 'pass.revokedBy']);

        return view('sales.show', compact('sale'));
    }
}
