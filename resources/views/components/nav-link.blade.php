@props(['route', 'icon', 'match' => null])
@php($active = request()->routeIs(...explode(',', $match ?? $route)))
<a href="{{ route($route) }}" @class(['nav-link', 'active' => $active]) @if($active) aria-current="page" @endif>
    <x-icon :name="$icon" class="h-5 w-5 text-slate-400" />
    <span>{{ $slot }}</span>
</a>
