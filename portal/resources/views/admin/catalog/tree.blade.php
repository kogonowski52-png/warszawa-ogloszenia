@php
    $location = $surface === 'location';
    $title = $location ? 'Lokalizacje' : 'Drzewo kategorii';
    $args = ['surface'=>$surface,'parent'=>$parent?->id];
    $sections = $item && !$location ? json_decode($item->landing_sections ?? '{}',true) : [];
    $aliases = $item && $location ? json_decode($item->aliases ?? '[]',true) : [];
    $postal = $item && $location ? json_decode($item->postal_codes ?? '[]',true) : [];
@endphp
<x-layouts.admin :title="$title">
    <div class="catalog-admin-links">
        <a class="btn secondary" href="{{ route('admin.catalog.tree',['surface'=>$surface]) }}">Węzły główne</a>
        <a class="btn secondary" href="{{ route('admin.catalog.tree',$args) }}#edycja">Dodaj węzeł</a>
        @if($location)
            <a class="btn secondary" href="{{ route('admin.catalog.import') }}">Import lokalizacji</a>
            <a class="btn secondary" href="{{ route('admin.catalog.export') }}">Eksport JSON</a>
            <a class="btn secondary" href="{{ route('admin.catalog.tree',['surface'=>'location','duplicates'=>1]) }}">Możliwe duplikaty</a>
        @else
            @can('catalog.attributes')<a class="btn secondary" href="{{ route('admin.catalog.attributes') }}">Atrybuty i filtry</a>@endcan
            @can('listings.rules')<a class="btn secondary" href="{{ route('admin.listings.policy',['category'=>$item?->id]) }}">Polityka publikacji</a>@endcan
        @endif
    </div>
    <div class="catalog-admin-columns">
        <section class="panel account-panel">
            <div class="section-head"><h2>{{ $parent?->name ?? 'Węzły główne' }}</h2><span class="status-tag">{{ $matches->count() }} pozycji</span></div>
            @if($trail)
                <nav aria-label="Poziom drzewa" class="catalog-pills">
                    <a href="{{ route('admin.catalog.tree',['surface'=>$surface]) }}">Początek</a>
                    @foreach($trail as $node)<a href="{{ route('admin.catalog.tree',['surface'=>$surface,'parent'=>$node->id]) }}">{{ $node->name }}</a>@endforeach
                </nav>
            @endif
            <form method="get" class="admin-links" action="{{ route('admin.catalog.tree',['surface'=>$surface]) }}">
                <x-ui.field name="q" id="tree-search" label="Szukaj w katalogu" :value="$data['q'] ?? ''" maxlength="80" />
                <x-ui.button type="submit" secondary>Szukaj</x-ui.button>
            </form>
            <form method="post" action="{{ route('admin.catalog.order',['surface'=>$surface]) }}" data-tree-order>
                @csrf
                <input type="hidden" name="parent_id" value="{{ $parent?->id }}">
                <ul class="catalog-admin-tree">
                    @foreach($matches as $node)
                        <li @unless(isset($data['q']) || isset($data['duplicates'])) draggable="true" data-tree-row @endunless>
                            <input type="hidden" name="order[]" value="{{ $node->id }}">
                            <div><h3>{{ $node->name }}</h3><p class="meta">/{{ $node->slug }} · {{ $node->is_active ? 'Aktywna' : ($node->archived_at ? 'Zarchiwizowana' : 'Wyłączona') }}@if($location) · {{ $node->kind }} @endif</p></div>
                            <div class="catalog-admin-row-actions">
                                @if($children->get($node->id))<a class="text-link" href="{{ route('admin.catalog.tree',['surface'=>$surface,'parent'=>$node->id]) }}">Podrzędne ({{ $children[$node->id] }})</a>@endif
                                <a class="text-link" href="{{ route('admin.catalog.tree',$args+['edit'=>$node->id]) }}#edycja">Edytuj</a>
                                @unless(isset($data['q']) || isset($data['duplicates']))
                                    <button type="button" class="btn secondary" data-tree-move="up" aria-label="Przesuń {{ $node->name }} w górę">↑</button>
                                    <button type="button" class="btn secondary" data-tree-move="down" aria-label="Przesuń {{ $node->name }} w dół">↓</button>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($matches->isEmpty())<p class="meta">Brak węzłów na tym poziomie lub dla podanej frazy.</p>@endif
                @if(!isset($data['q']) && !isset($data['duplicates']) && $matches->count() > 1)
                    <p class="meta" data-tree-status role="status">Przeciągnij pozycje lub użyj przycisków strzałek.</p>
                    <x-ui.button type="submit" secondary>Zapisz kolejność</x-ui.button>
                @endif
            </form>
        </section>
        <section class="panel account-panel" id="edycja">
            <h2>{{ $item ? 'Edycja węzła' : ($location ? 'Nowa lokalizacja' : 'Nowa kategoria') }}</h2>
            <form class="account-form" method="post" enctype="multipart/form-data" action="{{ route('admin.catalog.save',['surface'=>$surface]) }}">
                @csrf
                @if($item)<input type="hidden" name="id" value="{{ $item->id }}">@endif
                <x-ui.field name="name" id="node-name" label="Nazwa" :value="$item?->name" required maxlength="120" />
                <x-ui.field name="slug" id="node-slug" label="Slug" :value="$item?->slug" required maxlength="100" />
                <label>Węzeł nadrzędny<select name="parent_id"><option value="">Węzeł główny</option>
                    @foreach($nodes as $node)@unless($node->id === $item?->id)
                        <option value="{{ $node->id }}" @selected((int) old('parent_id',$item ? $item->parent_id : $parent?->id) === $node->id)>{{ $node->name }}</option>
                    @endunless @endforeach
                </select></label>
                <div class="input-grid">
                    <x-ui.field name="sort_order" id="node-order" type="number" label="Kolejność" :value="$item?->sort_order ?? 500" required min="0" max="100000" />
                    <label>Stan<select name="state">
                        @foreach(['active'=>'Aktywna','disabled'=>'Wyłączona','archived'=>'Zarchiwizowana'] as $value=>$label)
                            <option value="{{ $value }}" @selected($value === old('state',$item ? ($item->is_active ? 'active' : ($item->archived_at ? 'archived' : 'disabled')) : 'active'))>{{ $label }}</option>
                        @endforeach
                    </select></label>
                </div>
                @if($location)
                    <label>Typ lokalizacji<select name="kind">
                        @foreach(['region'=>'Województwo','county'=>'Powiat','municipality'=>'Gmina','city'=>'Miasto główne','district'=>'Dzielnica','town'=>'Miasto','village'=>'Wieś','area'=>'Obszar'] as $value=>$label)
                            <option value="{{ $value }}" @selected($value === old('kind',$item?->kind ?? 'town'))>{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <div class="input-grid">
                        <x-ui.field name="reference_latitude" id="node-lat" label="Szerokość referencyjna" :value="$item?->reference_latitude" inputmode="decimal" />
                        <x-ui.field name="reference_longitude" id="node-lon" label="Długość referencyjna" :value="$item?->reference_longitude" inputmode="decimal" />
                    </div>
                    <x-ui.field name="registry_id" id="node-registry" label="Identyfikator rejestru" :value="$item?->registry_id" maxlength="24" />
                    <x-ui.field name="source" id="node-source" label="Źródło danych" :value="$item?->source" maxlength="120" />
                    <x-ui.field name="aliases[0]" id="node-alias" label="Alias lub alternatywna nazwa" :value="$aliases[0] ?? ''" maxlength="100" />
                    @foreach(array_slice($aliases,1,null,true) as $position=>$alias)<input type="hidden" name="aliases[{{ $position }}]" value="{{ $alias }}">@endforeach
                    <x-ui.field name="postal_codes[0]" id="node-postal" label="Kod pocztowy" :value="$postal[0] ?? ''" maxlength="6" />
                    @foreach(array_slice($postal,1,null,true) as $position=>$code)<input type="hidden" name="postal_codes[{{ $position }}]" value="{{ $code }}">@endforeach
                    <label class="operation-confirm"><input type="checkbox" name="popular" value="1" @checked($item?->popular)> Pokaż w popularnych lokalizacjach</label>
                @else
                    <label>Ikona<select name="icon">@foreach(\App\Modules\Catalog\CatalogEditor::ICONS as $icon)
                        <option value="{{ $icon }}" @selected($icon === old('icon',$item?->icon ?? 'grid'))>{{ $icon }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="image" id="node-image" type="file" label="Grafika kategorii" accept="image/jpeg,image/png,image/webp" />
                    <x-ui.field name="description" id="node-description" type="textarea" label="Opis kategorii" :value="$item?->description" maxlength="1500" rows="3" />
                    <label>Zasady reklam<select name="ad_policy">@foreach(['allowed'=>'Dopuszczone','restricted'=>'Ograniczone','disabled'=>'Wyłączone'] as $value=>$label)
                        <option value="{{ $value }}" @selected($value === old('ad_policy',$item?->ad_policy ?? 'allowed'))>{{ $label }}</option>@endforeach
                    </select></label>
                    <input type="hidden" name="related[]" value="">
                    <label>Powiązane kategorie<select name="related[]" multiple size="4">
                        @foreach($nodes->whereNull('parent_id') as $node)<option value="{{ $node->id }}" @selected(in_array($node->id,$related,true))>{{ $node->name }}</option>@endforeach
                    </select></label>
                    <label class="operation-confirm"><input type="checkbox" value="1" name="show_popular" @checked($sections['popular'] ?? true)> Sekcja popularnych ofert</label>
                    <label class="operation-confirm"><input type="checkbox" value="1" name="show_locations" @checked($sections['locations'] ?? true)> Sekcja lokalizacji</label>
                @endif
                <fieldset class="cat-admin-fieldset"><legend>Widoczność w wyszukiwarkach</legend>
                    <x-ui.field name="seo_title" id="node-seo-title" label="Tytuł SEO" :value="$item?->seo_title" maxlength="160" />
                    <x-ui.field name="seo_description" id="node-seo-description" label="Opis SEO" :value="$item?->seo_description" maxlength="250" />
                    <label class="operation-confirm"><input type="checkbox" name="seo_indexable" value="1" @checked($item?->seo_indexable ?? true)> Dopuść indeksowanie strony z ofertami</label>
                </fieldset>
                <x-ui.button type="submit">Zapisz węzeł</x-ui.button>
            </form>
        </section>
    </div>
    @if($location && $item)
        <section class="panel account-panel"><h2>Połącz duplikat</h2>
            <p class="meta">Przenosi oferty i profile do lokalizacji docelowej, zapisuje przekierowanie i archiwizuje źródło.</p>
            <form method="post" class="account-form" action="{{ route('admin.catalog.merge') }}">
                @csrf<input type="hidden" name="source" value="{{ $item->id }}">
                <label>Lokalizacja docelowa<select name="destination" required><option value="">Wybierz</option>
                    @foreach($nodes->where('kind',$item->kind)->where('is_active',true) as $node)
                        @unless($node->id === $item->id)<option value="{{ $node->id }}">{{ $node->name }}</option>@endunless
                    @endforeach
                </select></label>
                <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam połączenie</label>
                <x-ui.button type="submit" secondary>Połącz lokalizacje</x-ui.button>
            </form>
        </section>
    @endif
</x-layouts.admin>
