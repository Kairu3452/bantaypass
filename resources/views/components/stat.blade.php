@props(['label', 'value', 'icon', 'hint' => null, 'tone' => 'brand'])
@php($tones = ['brand' => 'bg-brand-50 text-brand-600', 'blue' => 'bg-sky-50 text-sky-600', 'amber' => 'bg-amber-50 text-amber-600', 'dark' => 'bg-ink-900 text-brand-200'])
<div class="card card-pad">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $value }}</p>
        </div>
        <span class="rounded-xl p-2.5 {{ $tones[$tone] ?? $tones['brand'] }}"><x-icon :name="$icon" class="h-6 w-6" /></span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
