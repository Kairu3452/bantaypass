<x-app-layout title="Register Visitor">
    <x-page-header title="Register visitor" subtitle="Add a visitor so passes and opt-in face checks can be linked to them." />
    <form method="POST" action="{{ route('customers.store') }}" novalidate>
        @include('customers._form', ['submit' => 'Register visitor'])
    </form>
</x-app-layout>
