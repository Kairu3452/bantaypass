<x-app-layout title="Add Pass Type">
    <x-page-header title="Add pass type" subtitle="A product sold at the desk. Every sale issues a signed QR pass." />
    <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" novalidate>
        @include('products._form', ['submit' => 'Save pass type'])
    </form>
</x-app-layout>
