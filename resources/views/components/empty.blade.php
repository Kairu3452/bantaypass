@props(['icon' => 'inbox'])
<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="rounded-2xl bg-slate-100 p-3 text-slate-400"><x-icon :name="$icon" class="h-7 w-7" /></span>
    <p class="mt-3 text-sm text-slate-500">{{ $slot }}</p>
</div>
