<x-app-layout title="Edit Staff">
    <x-page-header title="Edit {{ $user->full_name }}" :subtitle="'@'.$user->username" />
    <form method="POST" action="{{ route('users.update', $user) }}" enctype="multipart/form-data" novalidate>
        @method('PUT')
        @include('users._form', ['submit' => 'Save changes'])
    </form>
</x-app-layout>
