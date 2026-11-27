@if (session('status'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700" role="status">
        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
        <span>{{ session('status') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
        <span>{{ session('error') }}</span>
    </div>
@endif
