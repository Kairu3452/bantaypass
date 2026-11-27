@csrf
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-pad space-y-5 lg:col-span-2">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="full_name" label="Full name" :value="$user->full_name" maxlength="100" required autocomplete="off" />
            <x-field name="username" label="Username" :value="$user->username" maxlength="50" required autocomplete="off" hint="Lowercase letters, numbers, . _ -" />
        </div>
        <div>
            <label class="label" for="role">Role <span class="text-rose-500">*</span></label>
            <select id="role" name="role" @class(['input', 'input-error' => $errors->has('role')])>
                @foreach (\App\Models\User::ROLES as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="hint">Security guards can sell passes, run the checkpoint, and register visitors. Property managers can also manage pass types, staff, and the audit log.</p>
            @error('role')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="password" label="{{ $user->exists ? 'New password' : 'Password' }}" type="password" autocomplete="new-password" :required="! $user->exists" hint="{{ $user->exists ? 'Leave blank to keep the current password. ' : '' }}8+ characters with upper and lower case letters and a number." />
            <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :required="! $user->exists" />
        </div>
    </div>
    <div class="card card-pad">
        <label class="label" for="avatar">Avatar</label>
        <div class="flex justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6">
            <img data-preview-for="avatar" src="{{ $user->avatar_url }}" alt="" class="{{ $user->avatar_url ? '' : 'hidden' }} h-32 w-32 rounded-full object-cover ring-4 ring-white">
            <div data-placeholder-for="avatar" class="{{ $user->avatar_url ? 'hidden' : '' }} flex h-32 w-32 items-center justify-center rounded-full bg-slate-200 text-slate-400"><x-icon name="user" class="h-12 w-12" /></div>
        </div>
        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
        <p class="hint">JPG, PNG, or WebP · max 2 MB · min 96×96. Cropped square to 256×256 and re-encoded.</p>
        @error('avatar')<p class="error">{{ $message }}</p>@enderror
        @if ($user->avatar)
            <label class="mt-3 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300"> Remove current avatar</label>
        @endif
    </div>
</div>
<div class="mt-6 flex justify-end gap-2">
    <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $submit }}</button>
</div>
