@php($pass = $result->pass)
@php($customer = $pass?->sale?->customer)
<x-app-layout title="Checkpoint">
    <x-page-header title="Pass check result">
        <x-slot:actions>
            <a href="{{ route('checkpoint.index') }}" class="btn btn-secondary"><x-icon name="scan" class="h-4 w-4" /> Scan another</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <div @class(['rounded-2xl border-2 p-6', 'border-brand-500 bg-brand-50' => $result->ok(), 'border-rose-400 bg-rose-50' => ! $result->ok()])>
                <div class="flex items-start gap-4">
                    <span @class(['rounded-2xl p-3', 'bg-brand-600 text-white' => $result->ok(), 'bg-rose-600 text-white' => ! $result->ok()])>
                        <x-icon :name="$result->ok() ? 'check' : 'x-circle'" class="h-8 w-8" />
                    </span>
                    <div>
                        <h2 @class(['text-xl font-bold', 'text-brand-700' => $result->ok(), 'text-rose-700' => ! $result->ok()])>{{ $result->ok() ? 'Valid pass' : 'Rejected' }}</h2>
                        <p class="mt-1 text-sm text-slate-700">{{ $result->message() }}</p>
                        <p class="mt-2 font-mono text-[11px] text-slate-500">check: {{ $result->code }}</p>
                    </div>
                </div>
            </div>

            @if ($pass)
                <div class="card card-pad mt-6">
                    <h3 class="font-semibold text-ink-900">Pass details</h3>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-500">Pass</dt><dd class="font-mono font-semibold">{{ strtoupper(substr($pass->pass_code, 0, 12)) }}</dd></div>
                        <div><dt class="text-slate-500">Status</dt><dd><x-pass-status :pass="$pass" /></dd></div>
                        <div><dt class="text-slate-500">Pass type</dt><dd class="font-medium">{{ $pass->sale->product->name }}</dd></div>
                        <div><dt class="text-slate-500">Admits</dt><dd class="font-medium">{{ $pass->admits }} {{ \Illuminate\Support\Str::plural('person', $pass->admits) }}</dd></div>
                        <div><dt class="text-slate-500">Visitor</dt><dd class="font-medium">{{ $customer?->full_name ?? 'Walk-in (confirm name from ID)' }}</dd></div>
                        <div><dt class="text-slate-500">Valid</dt><dd>{{ $pass->valid_from->format('M j, g:i A') }} – {{ $pass->valid_until->format('M j, g:i A') }}</dd></div>
                        @if ($pass->checked_in_at)
                            <div class="sm:col-span-2"><dt class="text-slate-500">Used</dt><dd>Checked in {{ $pass->checked_in_at->format('M j, g:i A') }} by {{ $pass->checkedInBy?->full_name }}</dd></div>
                        @endif
                    </dl>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2">
            @if ($result->ok())
                <div class="card card-pad">
                    <h3 class="font-semibold text-ink-900">Authenticate the visitor</h3>
                    <p class="mt-1 text-sm text-slate-500">A valid pass proves the visit was paid and approved. Now confirm the person.</p>

                    @if ($customer?->faceTemplate)
                        <div class="mt-5 rounded-xl border border-slate-200 p-4">
                            <div class="flex items-center justify-between">
                                <div class="text-sm font-semibold text-slate-800">Option A · Face check</div>
                                @if ($faceVerified)<x-badge color="green">Matched</x-badge>@else<x-badge>Opted in</x-badge>@endif
                            </div>
                            @if ($faceVerified)
                                <form method="POST" action="{{ route('checkpoint.check-in') }}" class="mt-3">
                                    @csrf
                                    <input type="hidden" name="method" value="face_match">
                                    <button class="btn btn-primary w-full"><x-icon name="login-door" class="h-4 w-4" /> Check in (face match)</button>
                                </form>
                            @else
                                <p class="mt-1 text-xs text-slate-500">One-to-one with {{ $customer->full_name }}'s template only. Blink check first.</p>
                                <a href="{{ route('checkpoint.face', $pass) }}" class="btn btn-dark mt-3 w-full"><x-icon name="face" class="h-4 w-4" /> Run face check</a>
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ route('checkpoint.check-in') }}" class="mt-5 rounded-xl border border-slate-200 p-4">
                        @csrf
                        <input type="hidden" name="method" value="id_sighted">
                        <div class="text-sm font-semibold text-slate-800">{{ $customer?->faceTemplate ? 'Option B · ' : '' }}ID sighting</div>
                        <label class="mt-3 flex items-start gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="id_sighted" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600">
                            I sighted the visitor's ID, the name matches, and I returned the ID. (Do not keep, photograph, or copy IDs.)
                        </label>
                        @error('id_sighted')<p class="error">{{ $message }}</p>@enderror
                        <button class="btn btn-primary mt-4 w-full"><x-icon name="login-door" class="h-4 w-4" /> Check in {{ $pass->admits }} {{ \Illuminate\Support\Str::plural('person', $pass->admits) }}</button>
                    </form>
                </div>
            @else
                <div class="card card-pad">
                    <h3 class="font-semibold text-ink-900">What to do</h3>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm text-slate-600">
                        <li>Do not admit on this pass.</li>
                        <li>Explain the reason to the visitor politely.</li>
                        <li>Sell a new pass if the visitor is approved, or call the supervisor.</li>
                        <li>This attempt is already recorded in the audit log.</li>
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
