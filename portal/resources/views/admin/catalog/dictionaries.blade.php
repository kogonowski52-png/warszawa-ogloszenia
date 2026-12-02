<x-layouts.admin title="Słowniki i import">
    <a class="text-link" href="{{ route('admin.catalog.attributes') }}">Wróć do atrybutów</a>
    <div class="catalog-admin-columns">
        <section class="panel account-panel"><h2>Dostępne słowniki</h2><ul class="catalog-admin-tree">
            @foreach($sets as $set)<li><div><h3>{{ $set->name }}</h3><p class="meta">{{ $set->dictionary_key }} · {{ $set->source }}</p></div></li>@endforeach
        </ul></section>
        <section class="panel account-panel">
            <h2>Import opcji słownika</h2>
            <p class="meta">Tablica JSON z kluczem <code>key</code>, etykietą <code>label</code> i opcjonalnym kluczem <code>parent</code>.</p>
            <form method="post" action="{{ route('admin.catalog.dictionaries') }}" class="account-form">
                @csrf
                @foreach(['key'=>'Klucz słownika','name'=>'Nazwa','source'=>'Źródło i warunki wykorzystania','parent'=>'Klucz słownika nadrzędnego'] as $key=>$label)
                    <x-ui.field :name="$key" :id="'dictionary-'.$key" :label="$label" :value="$fields[$key] ?? ''" :required="$key!=='parent'" />
                @endforeach
                <x-ui.field name="contents" id="dictionary-contents" type="textarea" label="Dane JSON" :value="$fields['contents'] ?? ''" rows="8" required />
                @if($preview)
                    <p role="status">Sprawdzono {{ count($preview) }} opcji.</p><ul>@foreach(array_slice($preview,0,12) as $option)<li>{{ $option['key'] }} · {{ $option['label'] }}</li>@endforeach</ul>
                    <label class="operation-confirm"><input type="checkbox" name="confirm" value="1"> Potwierdzam zapis i aktualizację podanych kluczy</label>
                    <button class="btn" type="submit" name="mode" value="apply">Zastosuj import</button>
                @endif
                <button class="btn secondary" type="submit" name="mode" value="preview">Sprawdź dane</button>
            </form>
        </section>
    </div>
</x-layouts.admin>
