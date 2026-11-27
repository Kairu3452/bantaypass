<x-app-layout title="Dashboard">
    <x-page-header title="Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ \Illuminate\Support\Str::of(auth()->user()->full_name)->before(' ') }}" subtitle="{{ now()->format('l, F j, Y · g:i A') }}">
        <x-slot:actions>
            <a href="{{ route('checkpoint.index') }}" class="btn btn-secondary"><x-icon name="scan" class="h-4 w-4" /> Checkpoint</a>
            <a href="{{ route('sales.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Record Sale</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Passes sold today" :value="$salesToday" icon="ticket" hint="Each sale issues one signed pass" />
        <x-stat label="Revenue today" :value="config('bantaypass.currency_symbol').number_format($revenueToday, 2)" icon="cash" tone="blue" />
        <x-stat label="Visitors on site" :value="$onSite" icon="users" tone="amber" hint="Checked in, not yet checked out" />
        <x-stat label="Registered visitors" :value="$visitorCount" icon="user" tone="dark" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-ink-900">Recent sales</h2>
                <a href="{{ route('sales.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View history</a>
            </div>
            @if ($recentSales->isEmpty())
                <x-empty icon="receipt">No sales yet. Record the first one.</x-empty>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Sale</th><th>Pass type</th><th>Visitor</th><th class="text-right">Qty</th><th class="text-right">Total</th><th>Pass</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($recentSales as $sale)
                            <tr>
                                <td><a href="{{ route('sales.show', $sale) }}" class="font-semibold text-ink-900 hover:text-brand-700">#{{ $sale->id }}</a><div class="text-xs text-slate-500">{{ $sale->created_at->format('M j, g:i A') }}</div></td>
                                <td>{{ $sale->product->name }}</td>
                                <td>{{ $sale->customer?->full_name ?? 'Walk-in' }}</td>
                                <td class="text-right">{{ $sale->quantity }}</td>
                                <td class="text-right font-medium"><x-money :amount="$sale->total_price" /></td>
                                <td><x-pass-status :pass="$sale->pass" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card card-pad">
                <h2 class="font-semibold text-ink-900">Last 7 days</h2>
                @php($max = max(1, collect($weekly)->max('total')))
                <div class="mt-5 flex h-40 gap-2">
                    @foreach ($weekly as $day)
                        <div class="flex flex-1 flex-col items-center gap-2">
                            <div class="flex w-full flex-1 items-end">
                                <div class="w-full rounded-t-md bg-brand-500/85" style="height: {{ max(3, round($day['total'] / $max * 100)) }}%" title="{{ $day['count'] }} sale(s) · ₱{{ number_format($day['total'], 2) }}"></div>
                            </div>
                            <span class="text-[11px] font-medium text-slate-500">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Revenue per day (₱{{ number_format(collect($weekly)->sum('total'), 2) }} total)</p>
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-ink-900">Low or out of stock</h2>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($lowStock as $product)
                        <li class="flex items-center justify-between px-6 py-3 text-sm">
                            <span>{{ $product->name }}</span>
                            @if ($product->isOutOfStock())
                                <x-badge color="red">Out of stock</x-badge>
                            @else
                                <x-badge color="amber">{{ $product->stock_quantity }} left</x-badge>
                            @endif
                        </li>
                    @empty
                        <li class="px-6 py-6 text-sm text-slate-500">All pass types have enough slots.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
