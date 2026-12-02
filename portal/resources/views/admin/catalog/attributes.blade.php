@php
    $optionText = collect($definition['options'] ?? [])->map(fn($label,$id) => $id.'='.$label)->implode("\n");
@endphp
<x-layouts.admin title="Atrybuty i filtry">
    <div class="catalog-admin-links">
        <a class="btn secondary" href="{{ route('admin.catalog.tree',['surface'=>'category']) }}">Drzewo kategorii</a>
        <a class="btn secondary" href="{{ route('admin.catalog.attributes') }}#definicja">Nowy atrybut</a>
        <a class="btn secondary" href="{{ route('admin.catalog.dictionaries') }}">Słowniki</a>
    </div>
    <div class="catalog-admin-columns">
        <section class="panel account-panel">
            <h2>Definicje współdzielone</h2>
            <form class="admin-links" action="{{ route('admin.catalog.attributes') }}" method="get">
                <x-ui.field name="q" id="attribute-search" label="Szukaj atrybutu" :value="$filter['q'] ?? ''" maxlength="80" /><x-ui.button type="submit" secondary>Szukaj</x-ui.button>
            </form>
            <ul class="catalog-admin-tree">
                @foreach($items as $row)
                    <li><div><h3>{{ $row->name }}</h3><p class="meta">{{ $row->attribute_key }} · wersja {{ $row->version }} @if($row->archived_at) · archiwalna @endif</p></div>
                        <a class="text-link" href="{{ route('admin.catalog.attributes',['attribute'=>$row->attribute_key]) }}#definicja">Edytuj</a></li>
                @endforeach
            </ul>
            {{ $items->links('components.ui.pagination') }}
        </section>
        <section class="panel account-panel" id="definicja">
            <h2>{{ $item ? 'Edycja definicji' : 'Nowy atrybut' }}</h2>
            <form method="post" class="account-form" action="{{ route('admin.catalog.attributes.save') }}">
                @csrf
                <x-ui.field name="key" id="attribute-key" label="Klucz atrybutu" :value="$item?->attribute_key" :readonly="$item!==null" required maxlength="40" />
                <x-ui.field name="name" id="attribute-name" label="Etykieta" :value="$item?->name" required maxlength="100" />
                <label>Typ<select name="type">
                    @foreach(['text'=>'Tekst','integer'=>'Liczba całkowita','decimal'=>'Liczba dziesiętna','money'=>'Kwota','date'=>'Data','boolean'=>'Tak lub nie','select'=>'Jedna opcja','multiple'=>'Wiele opcji','range'=>'Zakres','unit'=>'Wartość i jednostka'] as $value=>$label)
                        <option value="{{ $value }}" @selected(($definition['type'] ?? 'text') === $value)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <x-ui.field name="unit" id="attribute-unit" label="Jednostka" :value="$definition['unit'] ?? null" maxlength="24" />
                <div class="input-grid">
                    <x-ui.field name="minimum" id="attribute-min" label="Minimum" :value="$definition['rules']['min'] ?? null" inputmode="decimal" />
                    <x-ui.field name="maximum" id="attribute-max" label="Maksimum" :value="$definition['rules']['max'] ?? null" inputmode="decimal" />
                </div>
                <label>Słownik<select name="dictionary"><option value="">Własne opcje</option>
                    @foreach($dictionaries as $set)<option value="{{ $set->dictionary_key }}" @selected($item?->dictionary_key===$set->dictionary_key)>{{ $set->name }}</option>@endforeach
                </select></label>
                <x-ui.field name="options" id="attribute-options" type="textarea" label="Opcje w formacie klucz=etykieta" :value="$optionText" rows="4" maxlength="4500" />
                <x-ui.field name="depends_on" id="attribute-parent" label="Klucz pola nadrzędnego" :value="$definition['depends_on'] ?? null" maxlength="40" />
                <x-ui.field name="condition" id="attribute-condition" label="Wartości warunku rozdzielone przecinkiem" :value="implode(',',$definition['when'] ?? [])" maxlength="220" />
                @foreach(['required'=>'Wymagany','visible'=>'Widoczny w szczegółach','card'=>'Widoczny na karcie','filterable'=>'Dostępny w filtrach','archive'=>'Zarchiwizuj definicję'] as $key=>$label)
                    <label class="operation-confirm"><input type="checkbox" name="{{ $key }}" value="1"
                        @checked($key==='archive' ? $item?->archived_at : ($definition[$key] ?? in_array($key,['visible','filterable'],true)))> {{ $label }}</label>
                @endforeach
                <x-ui.button type="submit">Zapisz definicję</x-ui.button>
            </form>
            @if($item)
                <h3>Przypisania</h3>
                @if($links->isNotEmpty())<ul>@foreach($links as $link)<li>{{ $categories->get($link->category_id)?->name }} · {{ $link->inherit ? 'dziedziczone' : 'tylko w tym węźle' }}</li>@endforeach</ul>@endif
                <form method="post" action="{{ route('admin.catalog.attributes.assign') }}" class="account-form">
                    @csrf<input type="hidden" name="key" value="{{ $item->attribute_key }}">
                    <label>Kategoria<select name="category_id" required>
                        @foreach($categories as $node)<option value="{{ $node->id }}">{{ $node->name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="sort_order" id="attribute-order" label="Kolejność w kategorii" type="number" value="500" required min="0" max="100000" />
                    <label class="operation-confirm"><input type="checkbox" name="inherit" value="1" checked> Dziedzicz w podkategoriach</label>
                    <x-ui.button type="submit" secondary>Przypisz do kategorii</x-ui.button>
                </form>
            @endif
        </section>
    </div>
</x-layouts.admin>
