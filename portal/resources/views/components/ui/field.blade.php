@props(['name', 'label', 'type' => 'text', 'value' => '', 'hint' => null, 'id' => null])
@php($field = $id ?? $name)
<div class="field">
    <label for="{{ $field }}">{{ $label }}</label>
    @if($type === 'textarea')
        <textarea id="{{ $field }}" name="{{ $name }}" {{ $attributes }} @if($errors->has($name)) aria-invalid="true" @endif>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $field }}" name="{{ $name }}" type="{{ $type }}"
            @unless(in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endunless
            @if($hint) aria-describedby="{{ $field }}-hint" @endif
            @if($errors->has($name)) aria-invalid="true" @endif {{ $attributes }}>
    @endif
    @if($hint)<small id="{{ $field }}-hint">{{ $hint }}</small>@endif
</div>
