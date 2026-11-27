@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
@php($errorKey = str_replace(['[', ']'], ['.', ''], $name))
<div>
    <label for="{{ $name }}" class="label">{{ $label }} @if($required)<span class="text-rose-500">*</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif
        @if($required) required @endif
        {{ $attributes->class(['input', 'input-error' => $errors->has($errorKey)]) }}
        @error($errorKey) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @if ($hint)
        <p class="hint">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p id="{{ $name }}-error" class="error">{{ $message }}</p>
    @enderror
</div>
