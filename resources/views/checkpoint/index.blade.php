<x-app-layout title="Checkpoint" page="checkpoint">
    <x-page-header title="Lobby checkpoint" subtitle="Scan the visitor's QR pass. The system checks the signature, time window, single use, and revocation. You make the final decision." />

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="card card-pad lg:col-span-2">
            <h2 class="font-semibold text-ink-900">Verify a pass</h2>
            <div class="relative mt-4 overflow-hidden rounded-2xl bg-ink-950">
                <video data-scan-video class="aspect-square w-full object-cover" playsinline muted></video>
                <div data-scan-idle class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-slate-400">
                    <x-icon name="scan" class="h-14 w-14 text-brand-500" />
                    <p class="px-6 text-center text-xs">Use a USB QR scanner on the field below, or open the camera.</p>
                </div>
                <div class="pointer-events-none absolute inset-8 rounded-2xl border-2 border-brand-500/70"></div>
            </div>
            <button type="button" class="btn btn-dark mt-3 w-full" data-scan-start><x-icon name="camera" class="h-4 w-4" /> <span>Open camera scanner</span></button>
            <p data-scan-status class="mt-2 text-center text-xs text-slate-500"></p>

            <form method="POST" action="{{ route('checkpoint.verify') }}" class="mt-5" data-scan-form>
                @csrf
                <label for="token" class="label">Pass code</label>
                <textarea id="token" name="token" rows="3" class="input font-mono text-xs @error('token') input-error @enderror" placeholder="BP1.…" autofocus required>{{ old('token') }}</textarea>
                @error('token')<p class="error">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-primary mt-3 w-full"><x-icon name="shield" class="h-4 w-4" /> Verify pass</button>
            </form>
        </div>

        <div class="card lg:col-span-3">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-ink-900">On site now</h2>
                <x-badge color="blue">{{ $onSite->sum('admits') }} people · {{ $onSite->count() }} passes</x-badge>
            </div>
            @if ($onSite->isEmpty())
                <x-empty icon="users">Nobody is checked in.</x-empty>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Pass</th><th>Visitor</th><th>Pass type</th><th>In since</th><th>Verified by</th><th></th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($onSite as $pass)
                            <tr>
                                <td class="font-mono text-xs font-semibold">{{ strtoupper(substr($pass->pass_code, 0, 8)) }}<div class="font-sans font-normal text-slate-500">× {{ $pass->admits }}</div></td>
                                <td>{{ $pass->sale->customer?->full_name ?? 'Walk-in' }}</td>
                                <td>{{ $pass->sale->product->name }}</td>
                                <td class="text-xs">{{ $pass->checked_in_at->format('g:i A') }}<div class="text-slate-500">{{ $pass->checked_in_at->diffForHumans(null, true) }}</div></td>
                                <td class="text-xs">{{ $pass->checkedInBy?->full_name }}<div class="text-slate-500">{{ $pass->verification_method === 'face_match' ? 'Face match' : 'ID sighted' }}</div></td>
                                <td class="text-right"><form method="POST" action="{{ route('checkpoint.check-out', $pass) }}">@csrf<button class="btn btn-sm btn-secondary"><x-icon name="logout-door" class="h-4 w-4" /> Check out</button></form></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
