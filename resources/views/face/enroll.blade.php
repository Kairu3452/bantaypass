<x-app-layout title="Face Enrollment" page="face">
    <x-page-header title="Enroll face · {{ $customer->full_name }}" subtitle="Opt-in for consenting adult recurring visitors. Only 128 numbers are saved, encrypted. No photo leaves this screen." />

    <div class="grid gap-6 lg:grid-cols-5" data-face-app data-mode="enroll"
         data-models="{{ asset('models') }}" data-endpoint="{{ route('face.enroll.store', $customer) }}">
        <div class="card card-pad lg:col-span-3">
            @include('face._camera')
        </div>
        <div class="card card-pad lg:col-span-2">
            <h2 class="font-semibold text-ink-900">Consent (NPC Circular 2023-04)</h2>
            <div class="mt-3 rounded-xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                BantayPass will compare your live face with this one saved template when you show your own recurring pass at the lobby, to confirm it is you. It never searches you against other people. You can withdraw at any time and the template is deleted at once. Saying no does not affect your entry; the guard will check your ID instead.
            </div>
            <label class="mt-4 flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" data-consent="adult" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600"> The visitor is 18 years old or older.
            </label>
            <label class="mt-2 flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" data-consent="consent" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600"> The visitor read the notice above and freely agrees.
            </label>
            <div class="mt-5 space-y-2">
                <button type="button" class="btn btn-dark w-full" data-face-start disabled><x-icon name="camera" class="h-4 w-4" /> Start camera</button>
                <button type="button" class="btn btn-primary w-full" data-face-submit disabled><x-icon name="check" class="h-4 w-4" /> Save face template</button>
                <a href="{{ route('customers.show', $customer) }}" class="btn btn-secondary w-full">Cancel</a>
            </div>
            <p class="mt-4 text-xs text-slate-500">Tip: face the camera in good light, remove caps or masks, then blink once.</p>
        </div>
    </div>
</x-app-layout>
