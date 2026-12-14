<x-layouts.public :title="$title" :canonical="$canonical" :noindex="$noindex" description="Znajdź warszawskie firmy. Porównaj usługi, realizacje i opinie klientów.">
    <div class="wrap page companies-directory">
        <x-ui.breadcrumb label="Firmy" />
        <div class="company-directory-head">
            <div><h1>{{ $title }}</h1><p class="meta">Usługi, realizacje i opinie o firmach z {{ $installation->genitiveArea }}.</p></div>
            <x-ui.button :href="route('business.index')" secondary>Panel firmy</x-ui.button>
        </div>
        <form class="panel company-filters" action="{{ route('companies.index') }}" method="get">
            <div class="company-search-top">
                <label>Firma lub usługa<input type="search" name="q" minlength="2" maxlength="90" value="{{ $filters['q'] ?? '' }}" placeholder="np. renowacja oświetlenia"></label>
                <label>Kategoria działalności<select name="kategoria"><option value="">Wszystkie kategorie</option>
                    @foreach($categories as $node)<option value="{{ $node->slug }}" @selected(($filters['kategoria'] ?? '') === $node->slug)>{{ $node->name }}</option>@endforeach
                </select></label>
                <label>Lokalizacja<select name="lokalizacja"><option value="">{{ $installation->area }}</option>
                    @foreach($places as $place)<option value="{{ $place->slug }}" @selected(($filters['lokalizacja'] ?? '') === $place->slug)>{{ $place->name }}</option>@endforeach
                </select></label>
                <x-ui.button type="submit"><x-ui.icon name="search" /> Szukaj firm</x-ui.button>
            </div>
            <details class="company-filter-more" @if(array_intersect(['promien','obszar','ocena','opinie','otwarte','telefon','www','portfolio','oferty','zweryfikowane'],array_keys($filters))) open @endif>
                <summary>Więcej filtrów</summary>
                <div class="company-form-grid">
                    <label>Obszar obsługi<select name="obszar"><option value="">Dowolny</option>
                        @foreach($places as $place)<option value="{{ $place->slug }}" @selected(($filters['obszar'] ?? '') === $place->slug)>{{ $place->name }}</option>@endforeach
                    </select></label>
                    <label>Promień od lokalizacji (km)<input type="number" min="2" max="100" name="promien" value="{{ $filters['promien'] ?? '' }}"></label>
                    <label>Ocena od<select name="ocena"><option value="">Dowolna</option>@for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected(($filters['ocena'] ?? '') == $i)>{{ $i }}</option>@endfor</select></label>
                    <label>Co najmniej opinii<input type="number" min="1" max="1000" name="opinie" value="{{ $filters['opinie'] ?? '' }}"></label>
                </div>
                <div class="company-checks">
                    @foreach(['zweryfikowane'=>'Zweryfikowana firma','otwarte'=>'Otwarte teraz','telefon'=>'Telefon','www'=>'Strona WWW','portfolio'=>'Portfolio','oferty'=>'Aktywne ogłoszenia'] as $name=>$label)
                        <label><input type="checkbox" name="{{ $name }}" value="1" @checked(!empty($filters[$name]))> {{ $label }}</label>
                    @endforeach
                </div>
                <x-ui.button type="submit" secondary>Zastosuj filtry</x-ui.button>
            </details>
            <div class="company-directory-toolbar">
                <nav aria-label="Widok firm">@foreach((config('search.maps.enabled') ? ['grid'=>'Siatka','list'=>'Lista','map'=>'Mapa'] : ['grid'=>'Siatka','list'=>'Lista']) as $view=>$label)
                    <a class="btn secondary" href="{{ route('companies.index',array_replace($filters,['widok'=>$view])) }}" @if($mode === $view)aria-current="page"@endif>{{ $label }}</a>
                @endforeach</nav>
                <div class="company-sort"><label>Sortowanie<select name="sortuj">
                    @foreach(\App\Modules\Companies\CompanyCatalog::SORTS as $value=>$label)<option value="{{ $value }}" @selected(($filters['sortuj'] ?? 'relevance') === $value)>{{ $label }}</option>@endforeach
                </select></label><x-ui.button type="submit" secondary>Sortuj</x-ui.button></div>
            </div>
            <input type="hidden" name="widok" value="{{ $mode }}">
        </form>
        @include('monetization.sponsored-companies',['placements'=>$sponsored])
        @if($mode === 'map' && config('search.maps.enabled'))
            @include('companies.map',['mapUrl'=>route('companies.map',$filters),'mapName'=>'Firmy na mapie'])
        @endif
        <section aria-label="Wyniki katalogu firm" @class(['company-cards','company-list'=>$mode === 'list'])>
            @forelse($rows as $item)
                @php($logo = $logos->get($item->id))
                <article class="panel company-card">
                    <div class="company-card-main">
                        @if($logo)<img src="{{ route('companies.image',[$item->public_id,$logo->public_id,'miniatura']) }}" alt="" width="58" height="58" loading="lazy">
                        @else<span class="company-monogram" aria-hidden="true">{{ mb_substr($item->name,0,1) }}</span>@endif
                        <div><h2><a href="{{ \App\Modules\Companies\CompanyData::url($item) }}">{{ $item->name }}</a></h2>
                            <p class="meta">{{ $locationNames[$item->location_id] ?? '' }} @if($item->category_id && ($node = $categories->firstWhere('id',$item->category_id))) · {{ $node->name }}@endif</p></div>
                    </div>
                    @if($item->tagline)<p class="company-card-description">{{ $item->tagline }}</p>@endif
                    <div class="company-card-foot">
                        <span class="company-score"><x-ui.icon name="star" :size="16" /> {{ $item->rating_count ? number_format($item->rating_total/$item->rating_count,1,',','').' · '.$item->rating_count.' opinii' : 'Bez ocen' }}</span>
                        @if($item->verified_until && $item->verified_until > now()->toDateTimeString())<span class="company-verified">Zweryfikowana</span>@endif
                    </div>
                </article>
            @empty
                <div class="panel company-empty"><h2>Brak firm dla tych kryteriów</h2><p class="meta">Zmień lub usuń filtry, żeby poszerzyć wyniki.</p><a class="text-link" href="{{ route('companies.index') }}">Wszystkie firmy</a></div>
            @endforelse
        </section>
        <x-ui.pagination :paginator="$rows" />
        @unless($mode === 'map')<x-ui.ad-slot placement="directory-inline" :context="['category'=>$filters['kategoria'] ?? null,'location'=>$filters['lokalizacja'] ?? null]" />@endunless
    </div>
</x-layouts.public>
