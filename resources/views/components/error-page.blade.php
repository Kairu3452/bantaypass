@props(['code', 'title', 'message'])
<x-guest-layout :title="$title">
    <div class="flex min-h-full items-center justify-center bg-slate-50 px-6 py-16">
        <div class="w-full max-w-md text-center">
            <x-logo class="mx-auto h-14 w-14" />
            <p class="mt-6 font-mono text-sm font-semibold text-brand-700">Error {{ $code }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $title }}</h1>
            <p class="mt-3 text-sm text-slate-600">{{ $message }}</p>
            <div class="mt-8 flex justify-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Back to dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Go to sign-in</a>
                @endauth
            </div>
        </div>
    </div>
</x-guest-layout>
