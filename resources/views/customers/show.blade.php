<x-app-layout title="Visitor">
    <x-page-header :title="$customer->full_name" subtitle="Visitor since {{ $customer->created_at->format('F j, Y') }}">
        <x-slot:actions>
            <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-primary"><x-icon name="ticket" class="h-4 w-4" /> Sell a pass</a>
            @can('admin')
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary"><x-icon name="edit" class="h-4 w-4" /> Edit</a>
                <x-confirm-delete :action="route('customers.destroy', $customer)" message="Delete {{ $customer->full_name }}? Their face template is erased. Past sales are kept as walk-in." class="btn btn-secondary text-rose-600" />
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <div class="card card-pad">
                <h2 class="font-semibold text-ink-900">Contact</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Email</dt><dd class="font-medium">@can('admin'){{ $customer->email }}@else<span class="font-mono">{{ $customer->masked_email }}</span>@endcan</dd></div>
                    <div><dt class="text-slate-500">Mobile</dt><dd class="font-medium">@can('admin'){{ $customer->phone ?? '—' }}@else<span class="font-mono">{{ $customer->masked_phone ?? '—' }}</span>@endcan</dd></div>
                </dl>
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-ink-900">Face check (opt-in)</h2>
                    @if ($customer->faceTemplate)<x-badge color="green">Enrolled</x-badge>@else<x-badge>Not enrolled</x-badge>@endif
                </div>
                @if ($customer->faceTemplate)
                    <p class="mt-3 text-sm text-slate-600">Consent given {{ $customer->faceTemplate->consented_at->format('M j, Y g:i A') }}, enrolled by {{ $customer->faceTemplate->enrolledBy?->full_name }}. Only an encrypted 128-number template is stored. No photo.</p>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('face.enroll', $customer) }}" class="btn btn-sm btn-secondary"><x-icon name="face" class="h-4 w-4" /> Re-enroll</a>
                        <x-confirm-delete :action="route('face.destroy', $customer)" label="Withdraw consent" icon="eye-off" message="Withdraw consent and delete the face template now?" />
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-600">For consenting adult recurring visitors only (household help, regular contractors). Declining has no effect on entry: the guard sights the ID instead.</p>
                    <a href="{{ route('face.enroll', $customer) }}" class="btn btn-sm btn-dark mt-4"><x-icon name="face" class="h-4 w-4" /> Enroll with consent</a>
                @endif
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="border-b border-slate-100 px-6 py-4"><h2 class="font-semibold text-ink-900">Passes bought</h2></div>
            @if ($sales->isEmpty())
                <x-empty icon="receipt">No passes bought yet.</x-empty>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Sale</th><th>Pass type</th><th class="text-right">Qty</th><th class="text-right">Total</th><th>Sold by</th><th>Pass</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($sales as $sale)
                            <tr>
                                <td><a href="{{ route('sales.show', $sale) }}" class="font-semibold text-ink-900 hover:text-brand-700">#{{ $sale->id }}</a><div class="text-xs text-slate-500">{{ $sale->created_at->format('M j, Y g:i A') }}</div></td>
                                <td>{{ $sale->product->name }}</td>
                                <td class="text-right">{{ $sale->quantity }}</td>
                                <td class="text-right"><x-money :amount="$sale->total_price" /></td>
                                <td>{{ $sale->seller->full_name }}</td>
                                <td><x-pass-status :pass="$sale->pass" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $sales->links() }}
            @endif
        </div>
    </div>
</x-app-layout>
