@php($pass = $sale->pass)
<x-app-layout title="Sale #{{ $sale->id }}" page="sale-show">
    <x-page-header title="Sale #{{ $sale->id }}" subtitle="Recorded {{ $sale->created_at->format('F j, Y g:i A') }} by {{ $sale->seller->full_name }}">
        <x-slot:actions>
            <button type="button" class="btn btn-secondary" data-print><x-icon name="printer" class="h-4 w-4" /> Print</button>
            <a href="{{ route('sales.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> New sale</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="card lg:col-span-3">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-ink-900">Receipt</h2>
                <span class="font-mono text-xs text-slate-500">{{ config('bantaypass.property_name') }}</span>
            </div>
            <div class="p-6">
                <div class="flex items-center gap-4">
                    @if ($sale->product->image_url)<img src="{{ $sale->product->image_url }}" alt="" class="h-20 w-28 rounded-xl object-cover">@endif
                    <div>
                        <div class="text-lg font-semibold text-ink-900">{{ $sale->product->name }}</div>
                        <div class="text-sm text-slate-500">Valid {{ $sale->product->validity_hours }} hours from issue</div>
                    </div>
                </div>
                <dl class="mt-6 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Visitor</dt><dd class="font-medium">{{ $sale->customer?->full_name ?? 'Walk-in' }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Unit price</dt><dd><x-money :amount="$sale->unit_price" /></dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Quantity</dt><dd>× {{ $sale->quantity }}</dd></div>
                    <div class="flex justify-between py-3"><dt class="font-semibold text-slate-700">Total</dt><dd class="text-xl font-bold text-ink-900"><x-money :amount="$sale->total_price" /></dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Sold by</dt><dd class="flex items-center gap-2"><x-avatar :user="$sale->seller" class="h-6 w-6 text-[10px]" /> {{ $sale->seller->full_name }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-slate-500">Stock left now</dt><dd>{{ $sale->product->stock_quantity }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-ink-900">Signed visitor pass</h2>
                <x-pass-status :pass="$pass" />
            </div>
            @if ($pass)
                <div class="p-6 text-center">
                    <div class="mx-auto inline-block rounded-2xl border border-slate-200 bg-white p-3">
                        <canvas data-qr="{{ $pass->token() }}" width="240" height="240" class="h-60 w-60" aria-label="QR code of the signed pass"></canvas>
                    </div>
                    <div class="mt-3 font-mono text-sm font-semibold tracking-widest text-ink-900">{{ strtoupper(chunk_split(substr($pass->pass_code, 0, 12), 4, ' ')) }}</div>
                    <p class="mt-1 text-xs text-slate-500">Admits {{ $pass->admits }} · {{ $pass->valid_from->format('M j, g:i A') }} – {{ $pass->valid_until->format('M j, g:i A') }}</p>
                    <div class="mt-4 flex justify-center gap-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-qr-download="bantaypass-sale-{{ $sale->id }}.png"><x-icon name="download" class="h-4 w-4" /> Download pass</button>
                    </div>
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-left text-xs text-slate-500">
                        <x-icon name="key" class="mr-1 inline h-3.5 w-3.5" /> Ed25519-signed. The code holds a random pass ID, the property, the number admitted, and the time window. No name, no unit. It works once.
                    </p>
                    @if ($pass->status === \App\Models\Pass::CHECKED_IN)
                        <p class="mt-3 text-xs text-slate-600">Checked in {{ $pass->checked_in_at->format('M j, g:i A') }} by {{ $pass->checkedInBy?->full_name }} ({{ str_replace('_', ' ', $pass->verification_method) }})</p>
                        <form method="POST" action="{{ route('checkpoint.check-out', $pass) }}" class="mt-3">@csrf<button class="btn btn-sm btn-dark"><x-icon name="logout-door" class="h-4 w-4" /> Check out</button></form>
                    @elseif ($pass->status === \App\Models\Pass::CHECKED_OUT)
                        <p class="mt-3 text-xs text-slate-600">In {{ $pass->checked_in_at->format('g:i A') }} · Out {{ $pass->checked_out_at->format('g:i A') }} · stayed {{ $pass->checked_in_at->diffForHumans($pass->checked_out_at, true) }}</p>
                    @elseif ($pass->status === \App\Models\Pass::REVOKED)
                        <p class="mt-3 text-xs text-rose-600">Revoked {{ $pass->revoked_at->format('M j, g:i A') }} by {{ $pass->revokedBy?->full_name }}: {{ $pass->revoke_reason }}</p>
                    @elseif ($pass->displayStatus() === 'active')
                        <form method="POST" action="{{ route('checkpoint.revoke', $pass) }}" class="mt-4 flex gap-2 text-left" data-confirm="Revoke this pass? It will be rejected at the checkpoint.">
                            @csrf
                            <input name="reason" class="input py-2 text-xs" placeholder="Reason to revoke (e.g. resident cancelled)" required minlength="5" maxlength="255">
                            <button class="btn btn-sm btn-ghost-danger shrink-0">Revoke</button>
                        </form>
                        @error('reason')<p class="error text-left">{{ $message }}</p>@enderror
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
