@props(['action', 'message', 'label' => 'Delete', 'icon' => 'trash', 'method' => 'DELETE'])
<form method="POST" action="{{ $action }}" data-confirm="{{ $message }}" class="inline">
    @csrf
    @method($method)
    <button type="submit" {{ $attributes->merge(['class' => 'btn btn-sm btn-ghost-danger']) }}>
        <x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
    </button>
</form>
