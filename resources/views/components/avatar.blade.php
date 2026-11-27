@props(['user'])
@if ($user?->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}" {{ $attributes->merge(['class' => 'rounded-full object-cover ring-2 ring-white']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-ink-800 text-xs font-bold text-brand-200 ring-2 ring-white']) }}>{{ $user?->initials ?: '?' }}</span>
@endif
