@props(['color' => 'slate'])
@php($classes = [
    'slate' => 'bg-slate-100 text-slate-700',
    'green' => 'bg-brand-50 text-brand-700 ring-1 ring-brand-200',
    'amber' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
    'red' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
    'blue' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
    'dark' => 'bg-ink-900 text-white',
][$color] ?? 'bg-slate-100 text-slate-700')
<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>{{ $slot }}</span>
