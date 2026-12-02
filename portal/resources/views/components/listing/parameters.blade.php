@props(['definitions', 'parameters'])
@php
    $visible = array_filter($definitions, fn($field,$name) => $field['visible'] && isset($parameters[$name]), ARRAY_FILTER_USE_BOTH);
@endphp
@if($visible)
    <dl class="listing-parameters">
        @foreach($visible as $key => $field)
            @php
                $value = $parameters[$key];
                $display = match ($field['type']) {
                    'boolean' => $value ? 'Tak' : 'Nie',
                    'select' => $field['options'][$value] ?? $value,
                    'multiple' => implode(', ', array_map(fn($choice) => $field['options'][$choice] ?? $choice, $value)),
                    'money' => \App\Modules\Listings\ListingPrice::format($value),
                    'range' => $field['unit'] === 'PLN'
                        ? \App\Modules\Listings\ListingPrice::format($value['from']).' – '.\App\Modules\Listings\ListingPrice::format($value['to'])
                        : $value['from'].' – '.$value['to'],
                    'unit' => $value['value'].' '.($field['options'][$value['unit']] ?? ''),
                    default => $value.($field['unit'] ? ' '.$field['unit'] : ''),
                };
            @endphp
            <div><dt>{{ $field['name'] }}</dt><dd>{{ $display }}</dd></div>
        @endforeach
    </dl>
@endif
