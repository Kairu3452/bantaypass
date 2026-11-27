@props(['pass'])
@php($status = $pass?->displayStatus())
@switch($status)
    @case('active') <x-badge color="green">Active</x-badge> @break
    @case('checked_in') <x-badge color="blue">On site</x-badge> @break
    @case('checked_out') <x-badge color="slate">Checked out</x-badge> @break
    @case('revoked') <x-badge color="red">Revoked</x-badge> @break
    @case('expired') <x-badge color="amber">Expired</x-badge> @break
    @default <x-badge>—</x-badge>
@endswitch
