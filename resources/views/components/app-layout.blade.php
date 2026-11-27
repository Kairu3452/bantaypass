@props(['title' => null, 'page' => null])
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}BantayPass Pass Desk</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 font-sans text-slate-800 antialiased" @if($page) data-page="{{ $page }}" @endif>
@php($user = auth()->user())
<div class="min-h-full lg:flex">
    <aside class="hidden shrink-0 bg-ink-900 lg:block lg:w-64">
      <div class="sticky top-0 flex h-screen w-64 flex-col">
        <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <x-logo class="h-9 w-9" />
            <div>
                <div class="text-base font-bold tracking-tight text-white">BantayPass</div>
                <div class="text-[11px] font-medium tracking-wide text-brand-200 uppercase">Pass Desk</div>
            </div>
        </div>
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div class="space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Desk</p>
                <x-nav-link route="dashboard" icon="home">Dashboard</x-nav-link>
                <x-nav-link route="sales.create" icon="ticket">Record Sale</x-nav-link>
                <x-nav-link route="checkpoint.index" match="checkpoint.*" icon="scan">Checkpoint</x-nav-link>
                <x-nav-link route="sales.index" match="sales.index,sales.show" icon="history">Sales History</x-nav-link>
                <x-nav-link route="customers.index" match="customers.*,face.enroll" icon="users">Visitors</x-nav-link>
            </div>
            @can('admin')
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Management</p>
                    <x-nav-link route="products.index" match="products.*" icon="tag">Pass Types</x-nav-link>
                    <x-nav-link route="users.index" match="users.*" icon="shield">Staff</x-nav-link>
                    <x-nav-link route="audit.index" match="audit.*" icon="chain">Audit Log</x-nav-link>
                </div>
            @endcan
        </nav>
        <div class="border-t border-white/10 px-5 py-4 text-xs text-slate-400">
            <div class="font-semibold text-slate-200">{{ config('bantaypass.property_name') }}</div>
            <div class="mt-0.5 flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span> Local network · signed passes</div>
        </div>
      </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 lg:hidden">
                    <x-logo class="h-8 w-8" />
                    <span class="font-bold text-ink-900">BantayPass</span>
                </div>
                <nav class="hidden items-center gap-1 text-sm text-slate-500 lg:flex">
                    <span>{{ config('bantaypass.property_name') }}</span>
                    @if($title)
                        <x-icon name="chevron" class="h-4 w-4 text-slate-300" />
                        <span class="font-medium text-slate-700">{{ $title }}</span>
                    @endif
                </nav>
                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-semibold text-slate-800">{{ $user->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $user->roleLabel() }}</div>
                    </div>
                    <x-avatar :user="$user" class="h-10 w-10" />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm" title="Sign out">
                            <x-icon name="logout" class="h-4 w-4" /> <span class="hidden sm:inline">Sign out</span>
                        </button>
                    </form>
                </div>
            </div>
            <nav class="flex gap-1 overflow-x-auto border-t border-slate-100 px-3 py-2 lg:hidden">
                @foreach ([['dashboard','Dashboard'],['sales.create','Record Sale'],['checkpoint.index','Checkpoint'],['sales.index','History'],['customers.index','Visitors']] as [$r, $label])
                    <a href="{{ route($r) }}" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium {{ request()->routeIs($r) ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
                @can('admin')
                    @foreach ([['products.index','Pass Types'],['users.index','Staff'],['audit.index','Audit']] as [$r, $label])
                        <a href="{{ route($r) }}" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium {{ request()->routeIs($r) ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
                    @endforeach
                @endcan
            </nav>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
