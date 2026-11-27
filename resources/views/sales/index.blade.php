<x-app-layout title="Sales History">
    <x-page-header title="Sales History" subtitle="Every recorded sale with its pass type, visitor, staff member, quantity, total, and date.">
        <x-slot:actions>
            <a href="{{ route('sales.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Record Sale</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Transactions" :value="number_format($totals->count)" icon="receipt" />
        <x-stat label="Slots sold" :value="number_format($totals->units)" icon="ticket" tone="blue" />
        <x-stat label="Revenue" :value="config('bantaypass.currency_symbol').number_format($totals->revenue, 2)" icon="cash" tone="dark" />
    </div>

    <div class="card">
        <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 md:grid-cols-6">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Visitor name" class="input md:col-span-2">
            <select name="product" class="input">
                <option value="">All pass types</option>
                @foreach ($products as $p)<option value="{{ $p->id }}" @selected(($filters['product'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
            <select name="staff" class="input">
                <option value="">All staff</option>
                @foreach ($staff as $s)<option value="{{ $s->id }}" @selected(($filters['staff'] ?? '') == $s->id)>{{ $s->full_name }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input" aria-label="From date">
            <div class="flex min-w-0 gap-2">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input min-w-0" aria-label="To date">
                <button class="btn btn-dark" title="Filter"><x-icon name="filter" class="h-4 w-4" /></button>
            </div>
            @error('to')<p class="error md:col-span-6">{{ $message }}</p>@enderror
        </form>

        @if ($sales->isEmpty())
            <x-empty icon="receipt">No sales match these filters.</x-empty>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Sale #</th><th>Date</th><th>Pass type (product)</th><th>Visitor (customer)</th><th>Staff member</th><th class="text-right">Qty</th><th class="text-right">Total price</th><th>Pass</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($sales as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}" class="font-semibold text-ink-900 hover:text-brand-700">#{{ $sale->id }}</a></td>
                            <td class="whitespace-nowrap text-xs text-slate-600">{{ $sale->created_at->format('M j, Y') }}<br>{{ $sale->created_at->format('g:i A') }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    @if ($sale->product->image_url)<img src="{{ $sale->product->image_url }}" alt="" class="h-8 w-10 rounded object-cover">@endif
                                    <span>{{ $sale->product->name }}</span>
                                    @if ($sale->product->trashed())<x-badge>Archived</x-badge>@endif
                                </div>
                            </td>
                            <td>@if ($sale->customer)<a href="{{ route('customers.show', $sale->customer) }}" class="hover:text-brand-700">{{ $sale->customer->full_name }}</a>@else<span class="text-slate-400">Walk-in</span>@endif</td>
                            <td><div class="flex items-center gap-2"><x-avatar :user="$sale->seller" class="h-7 w-7 text-[10px]" /> {{ $sale->seller->full_name }}</div></td>
                            <td class="text-right font-medium">{{ $sale->quantity }}</td>
                            <td class="text-right font-semibold"><x-money :amount="$sale->total_price" /></td>
                            <td><x-pass-status :pass="$sale->pass" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $sales->links() }}
        @endif
    </div>
</x-app-layout>
