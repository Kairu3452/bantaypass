<x-app-layout title="Edit Visitor">
    <x-page-header title="Edit {{ $customer->full_name }}" />
    <form method="POST" action="{{ route('customers.update', $customer) }}" novalidate>
        @method('PUT')
        @include('customers._form', ['submit' => 'Save changes'])
    </form>
</x-app-layout>
