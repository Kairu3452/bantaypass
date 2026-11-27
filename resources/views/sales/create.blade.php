<x-app-layout title="Record Sale" page="sale-create">
    <x-page-header title="Record Sale" subtitle="Sell a pass. Stock goes down by the quantity, and a signed single-use QR pass is issued." />

    <form method="POST" action="{{ route('sales.store') }}" class="grid gap-6 lg:grid-cols-5" novalidate data-sale-form>
        @csrf
        <div class="card card-pad space-y-6 lg:col-span-3">
            <div>
                <label for="product_id" class="label">Pass type <span class="text-rose-500">*</span></label>
                <select id="product_id" name="product_id" required @class(['input', 'input-error' => $errors->has('product_id')])>
                    <option value="">Choose a pass type…</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}"
                                data-price="{{ $product->price }}" data-stock="{{ $product->stock_quantity }}"
                                data-image="{{ $product->image_url }}" data-hours="{{ $product->validity_hours }}"
                                @selected((string) old('product_id', $selectedProduct) === (string) $product->id)
                                @disabled($product->isOutOfStock())>
                            {{ $product->name }} — ₱{{ number_format($product->price, 2) }} ({{ $product->isOutOfStock() ? 'out of stock' : $product->stock_quantity.' left' }})
                        </option>
                    @endforeach
                </select>
                @error('product_id')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="customer_id" class="label">Visitor <span class="font-normal text-slate-400">(optional)</span></label>
                    <a href="{{ route('customers.create') }}" class="text-xs font-medium text-brand-700 hover:underline">+ Register visitor</a>
                </div>
                <select id="customer_id" name="customer_id" @class(['input', 'input-error' => $errors->has('customer_id')])>
                    <option value="">Walk-in (no visitor record)</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selectedCustomer) === (string) $customer->id)>{{ $customer->full_name }}</option>
                    @endforeach
                </select>
                @error('customer_id')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="max-w-xs">
                <label for="quantity" class="label">Quantity (people admitted) <span class="text-rose-500">*</span></label>
                <input id="quantity" name="quantity" type="number" min="1" max="{{ config('bantaypass.max_quantity_per_sale') }}" step="1" required
                       value="{{ old('quantity', 1) }}" @class(['input text-lg font-semibold', 'input-error' => $errors->has('quantity')])>
                @error('quantity')
                    <div class="mt-3 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                        <span><strong>Sale rejected.</strong> {{ $message }}</span>
                    </div>
                @enderror
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ route('sales.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-6"><x-icon name="ticket" class="h-4 w-4" /> Record sale &amp; issue pass</button>
            </div>
        </div>

        <aside class="lg:col-span-2">
            <div class="card overflow-hidden lg:sticky lg:top-24">
                <div class="aspect-[4/3] bg-slate-100">
                    <img data-summary-image alt="" class="hidden h-full w-full object-cover">
                    <div data-summary-placeholder class="flex h-full items-center justify-center text-slate-300"><x-icon name="ticket" class="h-14 w-14" /></div>
                </div>
                <div class="space-y-3 p-6 text-sm">
                    <h2 class="font-semibold text-ink-900">Summary</h2>
                    <div class="flex justify-between"><span class="text-slate-500">Unit price</span><span data-summary-price class="font-medium">—</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">In stock</span><span data-summary-stock class="font-medium">—</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Stock after sale</span><span data-summary-after class="font-medium">—</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Pass valid for</span><span data-summary-hours class="font-medium">—</span></div>
                    <div class="flex items-baseline justify-between border-t border-slate-100 pt-3"><span class="font-semibold text-slate-700">Total</span><span data-summary-total class="text-2xl font-bold text-ink-900">₱0.00</span></div>
                    <p data-summary-warning class="hidden rounded-lg bg-amber-50 p-2.5 text-xs font-medium text-amber-700">Quantity is more than the stock left. The server will reject this sale.</p>
                </div>
            </div>
        </aside>
    </form>
</x-app-layout>
