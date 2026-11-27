@csrf
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-pad space-y-5 lg:col-span-2">
        <x-field name="name" label="Pass type name" :value="$product->name" maxlength="100" required placeholder="e.g. Guest Day Pass" />
        <div class="grid gap-5 sm:grid-cols-3">
            <x-field name="price" label="Price (₱)" type="number" step="0.01" min="0" :value="$product->price" required />
            <x-field name="stock_quantity" label="Slots in stock" type="number" min="0" step="1" :value="$product->stock_quantity" required hint="Decreases with every sale" />
            <x-field name="validity_hours" label="Pass valid for (hours)" type="number" min="1" max="720" :value="$product->validity_hours" required />
        </div>
    </div>
    <div class="card card-pad">
        <label class="label" for="image">Image</label>
        <div class="overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50">
            <img data-preview-for="image" src="{{ $product->image_url }}" alt="" class="{{ $product->image_url ? '' : 'hidden' }} aspect-[4/3] w-full object-cover">
            <div data-placeholder-for="image" class="{{ $product->image_url ? 'hidden' : '' }} flex aspect-[4/3] items-center justify-center text-slate-300"><x-icon name="camera" class="h-10 w-10" /></div>
        </div>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
        <p class="hint">JPG, PNG, or WebP · max 2 MB · min 200×150. It is cropped to 640×480 and re-encoded before saving.</p>
        @error('image')<p class="error">{{ $message }}</p>@enderror
        @if ($product->image)
            <label class="mt-3 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300"> Remove current image</label>
        @endif
    </div>
</div>
<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('products.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $submit }}</button>
</div>
