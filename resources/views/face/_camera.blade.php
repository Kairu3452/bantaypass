<div class="relative overflow-hidden rounded-2xl bg-ink-950">
    <video data-face-video class="aspect-[4/3] w-full -scale-x-100 object-cover" playsinline muted></video>
    <canvas data-face-overlay class="pointer-events-none absolute inset-0 h-full w-full -scale-x-100"></canvas>
    <div data-face-idle class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-slate-400">
        <x-icon name="face" class="h-16 w-16 text-brand-500" />
        <p class="text-xs">Camera is off</p>
    </div>
</div>
<div class="mt-4 grid grid-cols-3 gap-2 text-center text-[11px] font-medium">
    <div data-step="face" class="rounded-lg bg-slate-100 px-2 py-2 text-slate-500">1 · Face found</div>
    <div data-step="blink" class="rounded-lg bg-slate-100 px-2 py-2 text-slate-500">2 · Blink (liveness)</div>
    <div data-step="read" class="rounded-lg bg-slate-100 px-2 py-2 text-slate-500">3 · Template read</div>
</div>
<p data-face-status class="mt-3 min-h-5 text-center text-sm text-slate-600" aria-live="polite"></p>
