<x-layouts.public :title="$title" :canonical="$canonical" :noindex="$noindex" :description="'Zlecenia usług w '.$installation->locativeArea.'. Sprawdź lokalizację i termin albo opublikuj własne zlecenie.'">
    <div class="wrap jobs-page">
        <x-ui.breadcrumb :label="$title" :parents="$category || $place ? ['Giełda zleceń'=>route('jobs.index')] : []" />
        @if(!$category && !$place && request()->query() === [])
            <header class="jobs-hero">
                <div class="jobs-hero-copy">
                    <p class="jobs-location"><x-ui.icon name="pin" :size="16" /> {{ $installation->area }}</p>
                    <h1>Giełda zleceń</h1>
                    <p>Opisz usługę, której potrzebujesz. Porównaj oferty lokalnych firm i wybierz wykonawcę.</p>
                    <div class="jobs-actions"><x-ui.button :href="route('jobs.start')"><x-ui.icon name="plus" /> Dodaj zlecenie</x-ui.button>
                    <x-ui.button :href="route('business.index')" secondary>Panel wykonawcy <x-ui.icon name="arrow" :size="16" /></x-ui.button></div>
                </div>
                <div class="jobs-hero-picture" aria-hidden="true"></div>
            </header>
            <nav class="jobs-quick" aria-label="Popularne kategorie zleceń">
                @foreach($groups as $group)
                    <a href="{{ route('jobs.landing',$group->slug) }}"><x-ui.icon :name="$group->icon ?: 'grid'" :size="18" />{{ $group->name }}</a>
                @endforeach
            </nav>
        @else
            <header class="jobs-section-head">
                <div><h1>{{ $title }}</h1><p class="meta">Zlecenia usług w {{ $installation->locativeArea }}</p></div>
                <x-ui.button :href="route('jobs.start')"><x-ui.icon name="plus" /> Dodaj zlecenie</x-ui.button>
            </header>
        @endif
        <form class="panel jobs-filter" method="get" action="{{ route('jobs.index') }}">
            <div class="jobs-filter-main">
                <label class="jobs-field">Szukana usługa<input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="np. montaż ogrodzenia"></label>
                <label class="jobs-field">Kategoria lub specjalizacja<select name="category"><option value="">Wszystkie kategorie</option>
                    @foreach($categories as $item)<option value="{{ $item->id }}" @selected((string)($category->id ?? request('category'))===(string)$item->id)>{{ $item->name }}</option>@endforeach
                </select></label>
                <label class="jobs-field">Lokalizacja<select name="place"><option value="">{{ $installation->area }}</option>
                    @foreach($places as $item)<option value="{{ $item->id }}" @selected((string)($place->id ?? request('place'))===(string)$item->id)>{{ $item->name }}</option>@endforeach
                </select></label>
                <x-ui.button type="submit"><x-ui.icon name="search" /> Szukaj zleceń</x-ui.button>
            </div>
            <details class="jobs-filter-more" @if(request()->hasAny(['radius','from','to','term','added','state','offers','photos','remote'])) open @endif>
                <summary><x-ui.icon name="sliders" :size="16" /> Filtry szczegółowe</summary>
                <div class="jobs-field-grid">
                    <label class="jobs-field">Promień od lokalizacji<select name="radius"><option value="">Wybrana lokalizacja</option>@foreach($radii as $radius)<option @selected((string)$radius===request('radius')) value="{{ $radius }}">{{ $radius }} km</option>@endforeach</select></label>
                    <label class="jobs-field">Budżet od (zł)<input name="from" inputmode="decimal" value="{{ request('from') }}"></label>
                    <label class="jobs-field">Budżet do (zł)<input name="to" inputmode="decimal" value="{{ request('to') }}"></label>
                    <label class="jobs-field">Termin<select name="term"><option value="">Dowolny</option>@foreach(\App\Modules\ServiceRequests\RequestData::SCHEDULES as $value=>$label)<option value="{{ $value }}" @selected(request('term')===$value)>{{ $label }}</option>@endforeach</select></label>
                    <label class="jobs-field">Data publikacji<select name="added"><option value="">Dowolna</option>@foreach([1=>'Ostatnie 24 godziny',7=>'Ostatni tydzień',30=>'Ostatni miesiąc'] as $value=>$label)<option value="{{ $value }}" @selected((string)$value===request('added'))>{{ $label }}</option>@endforeach</select></label>
                    <label class="jobs-field">Status<select name="state"><option value="">Wszystkie widoczne</option>@foreach(\App\Modules\ServiceRequests\RequestCatalog::STATES as $value=>$label)<option value="{{ $value }}" @selected(request('state')===$value)>{{ $label }}</option>@endforeach</select></label>
                    <label class="jobs-field">Liczba ofert<select name="offers"><option value="">Dowolna</option>@foreach(['none'=>'Bez ofert','1-3'=>'1–3 oferty','4+'=>'4 i więcej'] as $value=>$label)<option value="{{ $value }}" @selected(request('offers')===$value)>{{ $label }}</option>@endforeach</select></label>
                    <div class="jobs-checks"><label><input type="checkbox" name="photos" value="1" @checked(request()->boolean('photos'))> Ze zdjęciami</label><label><input type="checkbox" name="remote" value="1" @checked(request()->boolean('remote'))> Praca zdalna</label></div>
                </div>
                <div class="jobs-actions"><x-ui.button type="submit">Zastosuj filtry</x-ui.button><a class="text-link" href="{{ route('jobs.index') }}">Wyczyść</a></div>
            </details>
            <input type="hidden" name="view" value="{{ $mode }}">
            <input type="hidden" name="sort" value="{{ request('sort','newest') }}">
        </form>
        <div class="jobs-toolbar">
            <div><h2>{{ request('term') === 'urgent' ? 'Pilne zlecenia' : (request('q') ? 'Wyniki wyszukiwania' : 'Najnowsze zlecenia') }}</h2>
                <div class="jobs-filter-links"><a href="{{ route('jobs.index',['state'=>'active']) }}">Przyjmuje oferty</a><a href="{{ route('jobs.index',['term'=>'urgent','state'=>'active']) }}">Pilne</a></div>
            </div>
            <nav class="jobs-tabs" aria-label="Widok wyników">
                @foreach(config('search.maps.enabled') ? ['grid'=>'Siatka','list'=>'Lista','map'=>'Mapa'] : ['grid'=>'Siatka','list'=>'Lista'] as $value=>$label)
                    <a href="{{ url()->current().'?'.http_build_query(array_replace(request()->except('page'),['view'=>$value])) }}" @if($mode===$value) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="get" class="jobs-sort" action="{{ url()->current() }}">
                @foreach(request()->except(['sort','page']) as $name=>$value) @if(is_scalar($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
                <label class="jobs-field"><span class="sr-only">Sortuj zlecenia</span><select name="sort">@foreach(['newest'=>'Najnowsze','closing'=>'Wkrótce się kończą','budget'=>'Według budżetu'] as $value=>$label)<option value="{{ $value }}" @selected(request('sort','newest')===$value)>{{ $label }}</option>@endforeach</select></label>
                <x-ui.button secondary type="submit">Sortuj</x-ui.button>
            </form>
        </div>
        @if($mode==='map' && config('search.maps.enabled'))
            @include('companies.map',['mapName'=>'Zlecenia na mapie','mapKind'=>'job'])
        @endif
        <div @class(['jobs-grid','jobs-list'=>$mode==='list']) aria-label="Zlecenia">
            @forelse($rows as $item)
                @include('jobs.card')
            @empty
                <section class="jobs-empty panel"><x-ui.icon name="search" :size="32" /><h2>Brak zleceń dla tych kryteriów</h2><p>Poszerz lokalizację lub usuń filtry, żeby zobaczyć więcej zleceń.</p><x-ui.button secondary :href="route('jobs.index')">Wszystkie zlecenia</x-ui.button></section>
            @endforelse
        </div>
        <x-ui.pagination :paginator="$rows" />
        <x-ui.ad-slot :placement="$category ? 'jobs-category-inline' : ($place ? 'jobs-location-inline' : (request()->query() === [] ? 'jobs-home-inline' : 'jobs-results-inline'))" :context="['category'=>$category?->slug,'location'=>$place?->slug,'view'=>$mode]" />
    </div>
</x-layouts.public>
