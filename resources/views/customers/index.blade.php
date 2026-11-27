<x-app-layout title="Visitors">
    <x-page-header title="Visitors" subtitle="Registered visitors (customers). {{ auth()->user()->can('admin') ? 'Full contact details shown to property managers.' : 'Contact details are masked at the desk.' }}">
        <x-slot:actions>
            <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Register visitor</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <form method="GET" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name, email, or phone" class="input pl-9">
            </div>
            <button class="btn btn-secondary">Search</button>
        </form>
        @if ($customers->isEmpty())
            <x-empty icon="users">No visitors found.</x-empty>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th class="text-center">Passes bought</th><th>Face check</th><th>Registered</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($customers as $customer)
                        <tr>
                            <td><a href="{{ route('customers.show', $customer) }}" class="font-semibold text-ink-900 hover:text-brand-700">{{ $customer->full_name }}</a></td>
                            @can('admin')
                                <td>{{ $customer->email }}</td>
                                <td>{{ $customer->phone ?? '—' }}</td>
                            @else
                                <td class="font-mono text-xs">{{ $customer->masked_email }}</td>
                                <td class="font-mono text-xs">{{ $customer->masked_phone ?? '—' }}</td>
                            @endcan
                            <td class="text-center">{{ $customer->sales_count }}</td>
                            <td>@if ($customer->faceTemplate)<x-badge color="green"><x-icon name="face" class="h-3.5 w-3.5" /> Enrolled</x-badge>@else<span class="text-xs text-slate-400">Not enrolled</span>@endif</td>
                            <td class="text-xs text-slate-500">{{ $customer->created_at->format('M j, Y') }}</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('sales.create', ['customer' => $customer->id]) }}" class="btn btn-sm btn-secondary"><x-icon name="ticket" class="h-4 w-4" /> Sell</a>
                                @can('admin')
                                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-secondary"><x-icon name="edit" class="h-4 w-4" /></a>
                                    <x-confirm-delete :action="route('customers.destroy', $customer)" label="" message="Delete {{ $customer->full_name }}? Their face template is erased. Past sales are kept as walk-in." />
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $customers->links() }}
        @endif
    </div>
</x-app-layout>
