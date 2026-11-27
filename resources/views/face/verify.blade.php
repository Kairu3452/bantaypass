<x-app-layout title="Face Check" page="face">
    <x-page-header title="Face check · pass {{ strtoupper(substr($pass->pass_code, 0, 8)) }}" subtitle="One-to-one with {{ $customer->full_name }}'s enrolled template only. The guard makes the final decision." />

    <div class="grid gap-6 lg:grid-cols-5" data-face-app data-mode="verify"
         data-models="{{ asset('models') }}" data-endpoint="{{ route('checkpoint.face.verify', $pass) }}">
        <div class="card card-pad lg:col-span-3">
            @include('face._camera')
        </div>
        <div class="card card-pad lg:col-span-2">
            <h2 class="font-semibold text-ink-900">Steps</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-600">
                <li>Ask the visitor to face the camera.</li>
                <li>Ask them to blink once (checks it is a live person, not a printed photo).</li>
                <li>The system compares the live reading with the one template. Nothing is saved.</li>
            </ol>
            <div data-face-result class="mt-5 hidden rounded-xl p-4 text-sm"></div>
            <div class="mt-5 space-y-2">
                <button type="button" class="btn btn-dark w-full" data-face-start><x-icon name="camera" class="h-4 w-4" /> Start face check</button>
                <a href="{{ route('checkpoint.result') }}" class="btn btn-secondary w-full" data-face-continue>Back to check-in</a>
            </div>
            <p class="mt-4 text-xs text-slate-500">Failed or unsure? Use the ID sighting instead. Lighting, angle, caps, and masks lower accuracy.</p>
        </div>
    </div>
</x-app-layout>
