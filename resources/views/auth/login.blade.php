<x-guest-layout title="Sign in">
    <div class="flex min-h-full">
        <div class="relative hidden flex-1 overflow-hidden lg:block">
            <div class="absolute inset-0 bg-gradient-to-br from-ink-900 via-ink-800 to-ink-950"></div>
            <div class="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl"></div>
            <div class="absolute right-0 bottom-0 h-80 w-80 rounded-full bg-sky-500/10 blur-3xl"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <div class="flex items-center gap-3">
                    <x-logo class="h-11 w-11" />
                    <div>
                        <div class="text-xl font-bold">BantayPass</div>
                        <div class="text-xs tracking-wider text-brand-200 uppercase">Secure Residential Visitor Access</div>
                    </div>
                </div>
                <div class="max-w-md">
                    <h2 class="text-3xl leading-tight font-bold">Every visit authenticated, authorized, and accounted for.</h2>
                    <ul class="mt-8 space-y-4 text-sm text-slate-300">
                        <li class="flex gap-3"><x-icon name="ticket" class="h-5 w-5 shrink-0 text-brand-500" /> Ed25519-signed, single-use QR passes that hold no name or unit</li>
                        <li class="flex gap-3"><x-icon name="chain" class="h-5 w-5 shrink-0 text-brand-500" /> Hash-chained activity log that shows any edit or deletion</li>
                        <li class="flex gap-3"><x-icon name="face" class="h-5 w-5 shrink-0 text-brand-500" /> Opt-in, one-to-one face check. No photos stored</li>
                    </ul>
                </div>
                <p class="text-xs text-slate-500">The Cyber Cipher · IT0049 Web System Technologies</p>
            </div>
        </div>
        <div class="flex flex-1 items-center justify-center bg-slate-50 px-6 py-12 lg:max-w-xl">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <x-logo class="h-10 w-10" />
                    <span class="text-xl font-bold text-ink-900">BantayPass</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-ink-900">Staff sign-in</h1>
                <p class="mt-1 text-sm text-slate-500">Pass Desk for {{ config('bantaypass.property_name') }}</p>

                @if (session('status'))
                    <div class="mt-6 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" novalidate>
                    @csrf
                    <x-field name="username" label="Username" autocomplete="username" autofocus required />
                    <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Keep me signed in on this desk
                    </label>
                    <button type="submit" class="btn btn-primary w-full py-3">
                        <x-icon name="lock" class="h-4 w-4" /> Sign in
                    </button>
                </form>
                <p class="mt-8 text-center text-xs text-slate-400">Authorized staff only. Sign-ins and failed attempts are logged. Five wrong passwords lock the account for a minute.</p>
            </div>
        </div>
    </div>
</x-guest-layout>
