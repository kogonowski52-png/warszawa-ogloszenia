@php
    $id = 'param_'.$key;
    $name = 'parameters['.$key.']';
    $label = $field['name'].($field['unit'] ? ' ('.$field['unit'].')' : '').($field['required'] ? ' *' : '');
@endphp
@if(in_array($field['type'], ['select','boolean'], true))
    <div class="field" @if(!empty($field['depends_on'])) data-wizard-dependent="{{ $field['depends_on'] }}"
        data-conditions="{{ json_encode($field['when'] ?? [],JSON_THROW_ON_ERROR) }}" data-required="{{ $field['required'] ? 'yes' : 'no' }}" @endif><label for="{{ $id }}">{{ $label }}</label><select id="{{ $id }}" name="{{ $name }}" @required($field['required'] && empty($field['depends_on'])) data-options-by-parent="{{ !empty($field['option_parents']) ? 'yes' : 'no' }}">
        <option value="">Wybierz odpowiedź</option>
        @foreach($field['type'] === 'boolean' ? [0 => 'Nie', 1 => 'Tak'] : $field['options'] as $option => $text)
            <option value="{{ $option }}" data-parent-option="{{ $field['option_parents'][$option] ?? '' }}" @selected($value !== null && (string)(is_bool($value) ? (int)$value : $value) === (string) $option)>{{ $text }}</option>
        @endforeach
    </select></div>
@elseif($field['type'] === 'multiple')
    <fieldset class="check-list"><legend>{{ $label }}</legend>
        @foreach($field['options'] as $option => $text)<label><input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(is_array($value) && in_array($option, $value, true))> {{ $text }}</label>@endforeach
    </fieldset>
@elseif(in_array($field['type'], ['range','unit'], true))
    <fieldset><legend>{{ $label }}</legend><div class="input-grid">
        @if($field['type'] === 'range')
            <x-ui.field :name="$name.'[from]'" :id="$id.'_from'" :label="'Od · '.$field['name']" :value="$value['from'] ?? ''" inputmode="decimal" :required="$field['required']" />
            <x-ui.field :name="$name.'[to]'" :id="$id.'_to'" :label="'Do · '.$field['name']" :value="$value['to'] ?? ''" inputmode="decimal" :required="$field['required']" />
        @else
            <x-ui.field :name="$name.'[value]'" :id="$id.'_value'" :label="$field['name'].'" – wartość" :value="$value['value'] ?? ''" inputmode="decimal" :required="$field['required']" />
            <div class="field"><label for="{{ $id }}_unit">Jednostka</label><select id="{{ $id }}_unit" name="{{ $name }}[unit]">
                <option value="">Wybierz jednostkę</option>
                @foreach($field['options'] as $option => $text)<option value="{{ $option }}" @selected(($value['unit'] ?? '') === $option)>{{ $text }}</option>@endforeach
            </select></div>
        @endif
    </div></fieldset>
@else
    <x-ui.field :name="$name" :id="$id" :label="$label" :value="$value ?? ''"
        :type="$field['type'] === 'date' ? 'date' : ($field['type'] === 'integer' ? 'number' : 'text')"
        :inputmode="in_array($field['type'], ['decimal','money'], true) ? 'decimal' : null" :required="$field['required']" />
@endif
