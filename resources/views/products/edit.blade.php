<x-app-layout title="Edit Pass Type">
    <x-page-header title="Edit {{ $product->name }}" subtitle="Changing the price does not change past sales (each sale keeps its own unit price)." />
    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" novalidate>
        @method('PUT')
        @include('products._form', ['submit' => 'Save changes'])
    </form>
</x-app-layout>
