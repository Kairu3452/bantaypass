<x-app-layout title="Add Staff">
    <x-page-header title="Add staff account" />
    <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data" novalidate>
        @include('users._form', ['submit' => 'Create account'])
    </form>
</x-app-layout>
