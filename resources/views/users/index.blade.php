<x-app-layout title="Staff">
    <x-page-header title="Staff" subtitle="Accounts that can sign in to the Pass Desk. Passwords are stored as bcrypt hashes only.">
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add staff</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <form method="GET" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name or username" class="input pl-9">
            </div>
            <button class="btn btn-secondary">Search</button>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Staff member</th><th>Username</th><th>Role</th><th class="text-center">Sales recorded</th><th>Created</th><th class="text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$user" class="h-10 w-10" />
                                <div>
                                    <div class="font-semibold text-ink-900">{{ $user->full_name }}</div>
                                    @if ($user->is(auth()->user()))<div class="text-xs text-brand-700">You</div>@endif
                                </div>
                            </div>
                        </td>
                        <td class="font-mono text-xs">{{ $user->username }}</td>
                        <td>@if ($user->isAdmin())<x-badge color="dark">{{ $user->roleLabel() }}</x-badge>@else<x-badge color="blue">{{ $user->roleLabel() }}</x-badge>@endif</td>
                        <td class="text-center">{{ $user->sales_count }}</td>
                        <td class="text-xs text-slate-500">{{ $user->created_at->format('M j, Y') }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-secondary"><x-icon name="edit" class="h-4 w-4" /> Edit</a>
                            @unless ($user->is(auth()->user()))
                                <x-confirm-delete :action="route('users.destroy', $user)" label="" message="Delete the account {{ $user->username }}?" />
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="users">No staff found.</x-empty></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</x-app-layout>
