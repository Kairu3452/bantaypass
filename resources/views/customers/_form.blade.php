@csrf
<div class="card card-pad max-w-2xl space-y-5">
    <x-field name="full_name" label="Full name" :value="$customer->full_name" maxlength="100" required autocomplete="off" />
    <x-field name="email" label="Email" type="email" :value="$customer->email" maxlength="100" required autocomplete="off" />
    <x-field name="phone" label="Mobile number" :value="$customer->phone" maxlength="20" placeholder="09171234567" hint="Optional. Philippine mobile format." autocomplete="off" />
    <div class="rounded-xl bg-slate-50 p-4 text-xs text-slate-500">
        <strong class="text-slate-700">Privacy:</strong> only the name, email, and mobile number are collected. ID cards are sighted and returned, never copied or stored (NPC Circular 2022-03).
    </div>
    <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
        <a href="{{ $customer->exists ? route('customers.show', $customer) : route('customers.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $submit }}</button>
    </div>
</div>
