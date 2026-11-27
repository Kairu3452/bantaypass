<x-app-layout title="Audit Log">
    <x-page-header title="Audit log" subtitle="Tamper-evident record of every sign-in, sale, check, and change. Each entry is chained to the one before it with HMAC-SHA256.">
        <x-slot:actions>
            <a href="{{ route('audit.checkpoint') }}" class="btn btn-secondary"><x-icon name="download" class="h-4 w-4" /> Signed checkpoint</a>
            <form method="POST" action="{{ route('audit.verify') }}">@csrf<button class="btn btn-dark"><x-icon name="chain" class="h-4 w-4" /> Verify integrity</button></form>
        </x-slot:actions>
    </x-page-header>

    @if ($integrity)
        <div @class(['mb-6 rounded-2xl border-2 p-5', 'border-brand-500 bg-brand-50' => $integrity['ok'], 'border-rose-400 bg-rose-50' => ! $integrity['ok']])>
            <div class="flex items-start gap-3">
                <x-icon :name="$integrity['ok'] ? 'check-circle' : 'alert'" @class(['h-6 w-6 shrink-0', 'text-brand-600' => $integrity['ok'], 'text-rose-600' => ! $integrity['ok']]) />
                <div class="text-sm">
                    @if ($integrity['ok'])
                        <p class="font-semibold text-brand-700">Chain intact. {{ number_format($integrity['checked']) }} entries checked, no edits, deletions, or insertions found.</p>
                    @else
                        <p class="font-semibold text-rose-700">Chain broken at entry #{{ $integrity['broken_id'] }}. {{ $integrity['reason'] }}</p>
                        <p class="mt-1 text-rose-700">{{ number_format($integrity['checked']) }} entries before it are intact. Follow the log-integrity playbook and inform the DPO.</p>
                    @endif
                    <p class="mt-1 font-mono text-[11px] break-all text-slate-500">head: {{ $integrity['head'] }}</p>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="flex flex-wrap gap-1 border-b border-slate-100 p-4">
            <a href="{{ route('audit.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $action === '' ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">All</a>
            @foreach ($actions as $a)
                <a href="{{ route('audit.index', ['action' => $a]) }}" class="rounded-lg px-3 py-1.5 text-xs font-medium capitalize {{ $action === $a ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $a }}</a>
            @endforeach
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Time</th><th>Actor</th><th>Action</th><th>Subject</th><th>Details</th><th>Hash (chained)</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    @php($tone = str_contains($log->action, 'rejected') || str_contains($log->action, 'failed') || str_contains($log->action, 'locked') || str_contains($log->action, 'no_match') || str_contains($log->action, 'revoked') ? 'red' : (str_starts_with($log->action, 'sale') || str_contains($log->action, 'checked_in') || $log->action === 'face.match' ? 'green' : 'slate'))
                    <tr>
                        <td class="font-mono text-xs text-slate-500">{{ $log->id }}</td>
                        <td class="text-xs whitespace-nowrap">{{ $log->created_at->format('M j, g:i:s A') }}</td>
                        <td class="text-xs"><span class="font-medium">{{ $log->actor }}</span><div class="text-slate-400">{{ $log->ip_address }}</div></td>
                        <td><x-badge :color="$tone" class="font-mono">{{ $log->action }}</x-badge></td>
                        <td class="text-xs">{{ $log->subject_type ? $log->subject_type.' #'.$log->subject_id : '—' }}</td>
                        <td class="max-w-xs text-xs text-slate-600">
                            @foreach (array_filter((array) $log->details, fn ($v) => $v !== null && $v !== []) as $k => $v)
                                <span class="mr-2 inline-block"><span class="text-slate-400">{{ $k }}:</span> {{ is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'yes' : 'no') : $v) }}</span>
                            @endforeach
                        </td>
                        <td class="font-mono text-[11px] text-slate-400" title="prev {{ $log->prev_hash }}">{{ substr($log->hash, 0, 12) }}…</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="chain">No entries yet.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</x-app-layout>
