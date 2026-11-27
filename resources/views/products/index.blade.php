<x-app-layout title="Pass Types">
    <x-page-header title="Pass Types" subtitle="Products sold at the desk. Stock = slots available for each pass type.">
        <x-slot:actions>
            <a href="{{ route('products.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add pass type</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-slate-200">
            <a href="{{ route('products.index', ['q' => $search ?: null]) }}" class="rounded-lg px-4 py-1.5 text-sm font-medium {{ $showArchived ? 'text-slate-500 hover:text-slate-800' : 'bg-ink-900 text-white' }}">Active</a>
            <a href="{{ route('products.index', ['view' => 'archived', 'q' => $search ?: null]) }}" class="rounded-lg px-4 py-1.5 text-sm font-medium {{ $showArchived ? 'bg-ink-900 text-white' : 'text-slate-500 hover:text-slate-800' }}">Archived</a>
        </div>
        <form method="GET" class="flex gap-2">
            @if ($showArchived)<input type="hidden" name="view" value="archived">@endif
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search pass types" class="input w-64 pl-9">
            </div>
            <button class="btn btn-secondary">Search</button>
        </form>
    </div>

    @if ($products->isEmpty())
        <div class="card"><x-empty icon="tag">{{ $showArchived ? 'No archived pass types.' : 'No pass types yet.' }}</x-empty></div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($products as $product)
                <article class="card overflow-hidden">
                    <div class="relative aspect-[4/3] bg-slate-100">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <div class="flex h-full items-center justify-center text-slate-300"><x-icon name="ticket" class="h-14 w-14" /></div>
                        @endif
                        <div class="absolute top-3 left-3">
                            @if ($product->trashed())
                                <x-badge color="slate">Archived</x-badge>
                            @elseif ($product->isOutOfStock())
                                <x-badge color="red">Out of stock</x-badge>
                            @elseif ($product->isLowStock())
                                <x-badge color="amber">Low stock</x-badge>
                            @endif
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-semibold text-ink-900">{{ $product->name }}</h3>
                            <x-money :amount="$product->price" class="shrink-0 text-lg font-bold text-brand-700" />
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-slate-50 py-2"><dt class="text-slate-500">Stock</dt><dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $product->stock_quantity }}</dd></div>
                            <div class="rounded-lg bg-slate-50 py-2"><dt class="text-slate-500">Valid for</dt><dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $product->validity_hours }} h</dd></div>
                            <div class="rounded-lg bg-slate-50 py-2"><dt class="text-slate-500">Sales</dt><dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $product->sales_count }}</dd></div>
                        </dl>
                        <div class="mt-4 flex items-center justify-end gap-1 border-t border-slate-100 pt-4">
                            @if ($product->trashed())
                                <x-confirm-delete :action="route('products.restore', $product->id)" method="PATCH" label="Restore" icon="restore" message="Restore {{ $product->name }}?" class="text-brand-700 hover:bg-brand-50" />
                            @else
                                <a href="{{ route('sales.create', ['product' => $product->id]) }}" class="btn btn-sm btn-secondary"><x-icon name="ticket" class="h-4 w-4" /> Sell</a>
                                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-secondary"><x-icon name="edit" class="h-4 w-4" /> Edit</a>
                                <x-confirm-delete :action="route('products.destroy', $product)" label="Archive" icon="archive" message="Archive {{ $product->name }}? It will be hidden from Record Sale. Past sales are kept." />
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="card mt-6">{{ $products->links() }}</div>
    @endif
</x-app-layout>
