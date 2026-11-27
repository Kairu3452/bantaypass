<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visitor (customer) management.
 * Guards may list, view (masked) and register visitors.
 * Editing and deleting are admin only (see routes/web.php).
 */
class CustomerController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($w) => $w->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"));
            })
            ->withCount('sales')
            ->with('faceTemplate:id,customer_id,consented_at')
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());
        $this->audit->record('customer.created', $customer, ['name' => $customer->full_name]);

        return redirect()->route('customers.show', $customer)->with('status', "Visitor \"{$customer->full_name}\" registered.");
    }

    public function show(Customer $customer): View
    {
        $customer->load('faceTemplate.enrolledBy');
        $sales = $customer->sales()->with(['product', 'seller', 'pass'])->latest('id')->paginate(8);

        return view('customers.show', compact('customer', 'sales'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->fill($request->validated());
        $changes = array_keys($customer->getDirty());
        $customer->save();
        $this->audit->record('customer.updated', $customer, ['changed' => $changes]);

        return redirect()->route('customers.show', $customer)->with('status', 'Visitor details updated.');
    }

    /**
     * Erases the visitor record and any face template. Past sales are kept
     * for accounting, with the visitor link set to empty (walk-in).
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $name = $customer->full_name;
        $hadFace = $customer->faceTemplate()->exists();
        $salesCount = $customer->sales()->count();

        $customer->delete();
        $this->audit->record('customer.deleted', $customer, ['sales_kept' => $salesCount, 'face_template_erased' => $hadFace]);

        return redirect()->route('customers.index')->with('status', "Visitor \"{$name}\" deleted. {$salesCount} past sale(s) kept as walk-in.");
    }
}
