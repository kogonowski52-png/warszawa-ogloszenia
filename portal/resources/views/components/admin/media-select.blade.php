@props(['name', 'label', 'options', 'value' => null, 'field' => null])
<label>{{ $label }}
    <select name="{{ $name }}">
        <option value="">Wartość domyślna</option>
        @foreach($options as $option)
            <option value="{{ $option->public_id }}" @selected(old($field ?? $name, $value) === $option->public_id)>{{ $option->label }}</option>
        @endforeach
        @if($value && ! collect($options)->contains('public_id', $value))
            <option value="{{ $value }}" @selected(old($field ?? $name, $value) === $value)>Dotychczasowa grafika</option>
        @endif
    </select>
</label>
