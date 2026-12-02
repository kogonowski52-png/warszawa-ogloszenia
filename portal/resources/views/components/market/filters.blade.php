@props(['filter' => [], 'criteria' => null, 'radii' => [], 'facets' => []])
<form class="filter-form catalog-filters" action="{{ route('search') }}" method="GET" data-radius-form>
    @foreach(['q', 'kategoria', 'lokalizacja','widok','edycja'] as $name)
        @if(isset($filter[$name]))<input type="hidden" name="{{ $name }}" value="{{ $filter[$name] }}">@endif
    @endforeach
    <input type="hidden" name="lat" value="{{ $filter['lat'] ?? '' }}">
    <input type="hidden" name="lon" value="{{ $filter['lon'] ?? '' }}">
    <fieldset class="search-fieldgroup">
        <legend>Cena</legend>
        <div class="filter-range">
            <label>Cena od (PLN)<input type="number" step="0.01" name="cena_od" min="0" max="9999999.99" value="{{ str_replace(',', '.', (string) ($filter['cena_od'] ?? '')) }}"></label>
            <label>Cena do (PLN)<input type="number" step="0.01" name="cena_do" min="0" max="9999999.99" value="{{ str_replace(',', '.', (string) ($filter['cena_do'] ?? '')) }}"></label>
        </div>
        <label>Sposób podania ceny<select name="rodzaj_ceny"><option value="">Wszystkie</option>
            @foreach(config('listings.price_modes') as $key=>$name)<option value="{{ $key }}" @selected(($filter['rodzaj_ceny'] ?? '') === $key)>{{ $name }}</option>@endforeach
        </select></label>
    </fieldset>
    @if(($criteria?->definitions['area']['unit'] ?? null) === 'm²')
        <fieldset class="search-fieldgroup"><legend>Cena za m²</legend><div class="filter-range">
            <label>Cena za m² od<input type="number" name="cena_m2_od" min="0" max="10000000" value="{{ $filter['cena_m2_od'] ?? '' }}"></label>
            <label>Cena za m² do<input type="number" name="cena_m2_do" min="0" max="10000000" value="{{ $filter['cena_m2_do'] ?? '' }}"></label>
        </div></fieldset>
    @endif
    @if(count($criteria?->definitions ?? []))
        <fieldset class="search-fieldgroup"><legend>Parametry kategorii</legend>
            @foreach($criteria->definitions as $key=>$field)
                @php
                    $name = 'param['.$key.']';
                    $selection = $filter['param'][$key] ?? null;
                    $label = $field['name'].($field['unit'] ? ' · '.$field['unit'] : '');
                @endphp
                @if(in_array($field['type'], ['integer','decimal','money','range','date','unit'], true))
                    <fieldset><legend>{{ $label }}</legend><div class="filter-range">
                        <label>{{ $field['name'] }} od <input name="{{ $name }}[od]" type="{{ $field['type'] === 'date' ? 'date' : 'text' }}" inputmode="decimal" value="{{ $selection['od'] ?? '' }}"></label>
                        <label>{{ $field['name'] }} do <input name="{{ $name }}[do]" type="{{ $field['type'] === 'date' ? 'date' : 'text' }}" inputmode="decimal" value="{{ $selection['do'] ?? '' }}"></label>
                    </div>
                    @if($field['type'] === 'unit')
                        <label>Jednostka · {{ $field['name'] }}<select name="{{ $name }}[jednostka]"><option value="">Dowolna</option>
                            @foreach($field['options'] as $code=>$option)<option value="{{ $code }}" @selected(($selection['jednostka'] ?? '') === $code)>{{ $option }}</option>@endforeach
                        </select></label>
                    @endif</fieldset>
                @elseif(in_array($field['type'], ['select','multiple','boolean'], true))
                    @php $options = $field['type'] === 'boolean' ? [1=>'Tak',0=>'Nie'] : $field['options']; @endphp
                    <details class="filter-options" @if($selection || in_array($key,['brand','model','rooms','area'],true)) open @endif>
                        <summary>{{ $label }}</summary>
                        <fieldset data-filter-field="{{ $key }}" data-dependency="{{ $field['depends_on'] ?? '' }}"><legend class="sr-only">{{ $label }}</legend>
                            @foreach($options as $code=>$option)
                                <label class="filter-check" data-option-parent="{{ $field['option_parents'][$code] ?? '' }}">
                                    <input type="checkbox" name="{{ $name }}[]" value="{{ $code }}" @checked(in_array((string) $code,array_map('strval',(array) $selection),true))>
                                    <span>{{ $option }}</span>@if(isset($facets[$key][$code]))<small>{{ $facets[$key][$code] }}</small>@endif
                                </label>
                            @endforeach
                        </fieldset>
                    </details>
                @else
                    <label>{{ $label }}<input type="text" name="{{ $name }}" maxlength="120" value="{{ is_string($selection) ? $selection : '' }}"></label>
                @endif
            @endforeach
        </fieldset>
    @endif
    <fieldset class="search-fieldgroup">
        <legend>Lokalizacja i okolica</legend>
        <label>Promień<select name="promien"><option value="">Wybrana lokalizacja</option>
            @foreach($radii as $km)<option value="{{ $km }}" @selected((int) ($filter['promien'] ?? 0) === $km)>{{ $km }} km</option>@endforeach
        </select></label>
        <button type="button" class="btn secondary" data-use-location><x-ui.icon name="pin" :size="16" /> Użyj mojej lokalizacji</button>
        <p class="meta" role="status" data-geo-status>Odległość od punktu referencyjnego w linii prostej.</p>
    </fieldset>
    <details class="filter-options additional-filters">
        <summary>Pozostałe filtry</summary>
        @foreach([
            'rodzaj'=>['Rodzaj ogłoszenia',config('listings.types')],
            'stan'=>['Stan produktu',config('listings.conditions')],
            'konto'=>['Konto',['private'=>'Prywatne','company'=>'Firmowe']],
            'kontakt'=>['Kontakt',['telefon'=>'Telefon','profil'=>'Profil publiczny']],
            'aktywnosc'=>['Dostępność',['dostepne'=>'Dostępne','zarezerwowane'=>'Zarezerwowane']],
            'od_dni'=>['Dodane w okresie',[1=>'Ostatnia doba',3=>'Ostatnie 3 dni',7=>'Ostatni tydzień',14=>'Ostatnie 2 tygodnie',30=>'Ostatni miesiąc',90=>'Ostatnie 3 miesiące']],
        ] as $key=>[$label,$choices])
            <label>{{ $label }}<select name="{{ $key }}"><option value="">Wszystkie</option>
                @foreach($choices as $value=>$option)<option value="{{ $value }}" @selected((string) ($filter[$key] ?? '') === (string) $value)>{{ $option }}</option>@endforeach
            </select></label>
        @endforeach
        <label class="filter-check"><input type="checkbox" name="zdjecia" value="1" @checked(!empty($filter['zdjecia']))> Ze zdjęciami</label>
        <label class="filter-check"><input type="checkbox" name="zweryfikowane" value="1" @checked(!empty($filter['zweryfikowane']))> Zweryfikowana firma</label>
    </details>
    <label>Sortowanie<select name="sortuj"><option value="">Domyślne</option>
        @foreach(\App\Modules\Search\SearchCriteria::SORTS as $key=>$label)<option value="{{ $key }}" @selected(($filter['sortuj'] ?? '') === $key)>{{ $label }}</option>@endforeach
    </select></label>
    <x-ui.button type="submit">Zastosuj filtry</x-ui.button>
    <a class="text-link" href="{{ route('search') }}">Wyczyść filtry</a>
</form>
