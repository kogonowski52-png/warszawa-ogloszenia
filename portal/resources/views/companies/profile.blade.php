@php
    $companyUrl = \App\Modules\Companies\CompanyData::url($site);
    $brandImage = $cover ? route('companies.image',[$site->public_id,$cover->public_id,'podglad']) : null;
    $extended = (bool)$plan['rules']['extended'];
    $avg = $site->rating_count ? number_format($site->rating_total/$site->rating_count,1,',','') : null;
    $services = $entries->get('service',collect());
    $projects = $entries->get('project',collect());
    $sections = ['opis'=>'O firmie','uslugi'=>'Usługi','cennik'=>'Cennik','portfolio'=>'Portfolio','galeria'=>'Galeria','oddzialy'=>'Oddziały','oferty'=>'Ogłoszenia','opinie'=>'Opinie','kontakt'=>'Kontakt'];
    $visible = ['opis'=>!empty($data['description']),'uslugi'=>$services->isNotEmpty(),'cennik'=>$entries->has('price'),'portfolio'=>$projects->isNotEmpty(),
        'galeria'=>$gallery->isNotEmpty(),'oddzialy'=>$entries->has('branch'),'oferty'=>$listings->isNotEmpty(),'opinie'=>true,'kontakt'=>true];
@endphp
<x-layouts.public :title="$site->name.' · '.($locations[$site->location_id] ?? $installation->city)" :canonical="$companyUrl"
        :description="\Illuminate\Support\Str::limit($data['description'] ?? '',155)" :image="$brandImage" :noindex="request()->hasAny(['opinie','projekt'])">
    <div class="wrap page company-profile">
        <x-ui.breadcrumb :label="$site->name" :parents="['Firmy'=>route('companies.index')]" />
        <header @class(['company-hero','company-extended'=>$extended])>
            @if($brandImage)<img class="company-cover" src="{{ $brandImage }}" width="1280" height="320" alt="">@endif
            <div class="company-identity">
                @if($logo)<img src="{{ route('companies.image',[$site->public_id,$logo->public_id,'miniatura']) }}" class="company-logo" width="82" height="82" alt="">
                @else<span class="company-monogram company-logo" aria-hidden="true">{{ mb_substr($site->name,0,1) }}</span>@endif
                <div class="company-title"><h1>{{ $site->name }}</h1>@if(!empty($data['tagline']))<p>{{ $data['tagline'] }}</p>@endif
                    <div class="company-identity-tags">
                        <span>{{ $locations[$site->location_id] ?? $installation->city }}</span>
                        @if(isset($categoryNames[$site->category_id]))<span>{{ $categoryNames[$site->category_id] }}</span>@endif
                        <a href="#opinie" class="company-score"><x-ui.icon name="star" :size="17" />{{ $avg ? $avg.' · '.$site->rating_count.' opinii' : 'Bez ocen' }}</a>
                        @if($verified)<span class="company-verified">Zweryfikowana firma</span>@endif
                    </div>
                </div>
                <x-ui.button :href="route('companies.inquiry',[$site->public_id,'mode'=>'quote'])">Poproś o wycenę</x-ui.button>
            </div>
        </header>
        <nav class="company-section-nav" aria-label="Sekcje wizytówki">@foreach($sections as $name=>$label)
            @if($visible[$name])<a href="#{{ $name }}">{{ $label }}</a>@endif
        @endforeach</nav>
        <div class="company-profile-layout">
            <div class="company-profile-main">
                @if($visible['opis'])
                    @if($promotedService)
                <section class="panel finance-card mon-sponsored-card" aria-label="Promowana usługa"
                    data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promotedService) }}" data-mon-csrf="{{ csrf_token() }}">
                    <span class="mon-label">Sponsorowane</span>
                    <h2><a href="{{ \App\Modules\Monetization\PromotionAnalytics::url($promotedService) }}" rel="sponsored">{{ $promotedService->title }}</a></h2>
                </section>
            @endif
            <section class="panel company-panel" id="opis"><h2>O firmie</h2><p class="company-text">{{ $data['description'] }}</p>
                        @if(!empty($data['specialties']))<p class="meta">Specjalizacje · {{ $data['specialties'] }}</p>@endif
                        @if($entries->has('certificate'))
                            <h3>Certyfikaty deklarowane przez firmę</h3>
                            <ul>@foreach($entries->get('certificate') as $entry)@php($item = \App\Modules\Companies\CompanyData::decode($entry->public_data))
                                <li>{{ $item['title'] }} @if(!empty($item['issuer']))· {{ $item['issuer'] }}@endif @if(!empty($item['valid_until']))· ważny do {{ $item['valid_until'] }}@endif</li>
                            @endforeach</ul>
                        @endif
                    </section>
                @endif
                @if($services->isNotEmpty())
                    <section class="panel company-panel" id="uslugi"><h2>Usługi</h2><div class="company-tile-grid">
                        @foreach($services as $entry)
                            @php($item = \App\Modules\Companies\CompanyData::decode($entry->public_data))
                            @php($main = $entryPhotos->get($entry->id,collect())->first())
                            <article class="company-tile">
                                @if($main)<img src="{{ route('companies.image',[$site->public_id,$main->public_id,'miniatura']) }}" alt="" loading="lazy" width="280" height="155">@endif
                                <div><h3><a href="{{ route('companies.detail',[\App\Modules\Companies\CompanyData::slug($site),$entry->public_id]) }}">{{ $item['title'] }}</a></h3>
                                    @if(!empty($item['description']))<p class="meta">{{ \Illuminate\Support\Str::limit($item['description'],120) }}</p>@endif
                                    <p class="company-price">{{ \App\Modules\Companies\CompanyEntries::price($item) }} @if(!empty($item['vat']))<span>{{ $item['vat']==='net' ? 'netto' : 'brutto' }}</span>@endif</p>
                                    <a class="text-link" href="{{ route('companies.inquiry',[$site->public_id,'service'=>$entry->public_id,'mode'=>'quote']) }}">Zapytaj o usługę</a>
                                </div>
                            </article>
                        @endforeach
                    </div></section>
                @endif
                @if($entries->has('price'))
                    <section class="panel company-panel" id="cennik"><h2>Cennik</h2>
                        @foreach($entries->get('price')->map(fn($row)=>\App\Modules\Companies\CompanyData::decode($row->public_data))->groupBy(fn($row)=>$row['group'] ?? 'Pozycje cennika') as $group=>$prices)
                            <h3>{{ $group }}</h3>
                            <dl class="company-price-list">@foreach($prices as $item)<div><dt>{{ $item['title'] }} @if(!empty($item['unit']))<small>· {{ $item['unit'] }}</small>@endif
                                @if(!empty($item['description']))<p class="meta">{{ $item['description'] }}</p>@endif
                                @if(!empty($item['surcharge']))<p class="meta">Dodatkowe koszty · {{ $item['surcharge'] }}</p>@endif</dt>
                                <dd>{{ \App\Modules\Companies\CompanyEntries::price($item) }} @if(!empty($item['vat']))<small>{{ $item['vat']==='net' ? 'netto' : 'brutto' }}</small>@endif</dd></div>@endforeach</dl>
                        @endforeach
                        <p class="meta">Ceny orientacyjne ustalisz z firmą przed zleceniem prac.</p>
                    </section>
                @endif
                @if($projects->isNotEmpty())
                    <section class="panel company-panel" id="portfolio"><h2>Portfolio realizacji</h2>
                        @php($projectTopics = $projects->map(fn($row)=>\App\Modules\Companies\CompanyData::decode($row->public_data)['category_id'] ?? null)->filter()->unique())
                        @if($projectTopics->isNotEmpty())<form class="company-inline-form" action="{{ $companyUrl }}#portfolio" method="get">
                            <label>Kategoria realizacji<select name="projekt"><option value="">Wszystkie realizacje</option>
                                @foreach($projectTopics as $topic)@if(isset($categoryNames[$topic]))<option value="{{ $topic }}" @selected((int)request('projekt')===$topic)>{{ $categoryNames[$topic] }}</option>@endif @endforeach
                            </select></label><x-ui.button type="submit" secondary>Filtruj realizacje</x-ui.button>
                        </form>@endif
                        <div class="company-tile-grid">
                            @forelse($projects->filter(fn($row)=>!request('projekt') || (int)(\App\Modules\Companies\CompanyData::decode($row->public_data)['category_id'] ?? 0)===(int)request('projekt'))->take(30) as $entry)
                                @php($item = \App\Modules\Companies\CompanyData::decode($entry->public_data))
                                @php($main = $entryPhotos->get($entry->id,collect())->first())
                                <article class="company-tile"><a href="{{ route('companies.detail',[\App\Modules\Companies\CompanyData::slug($site),$entry->public_id]) }}">
                                    @if($main)<img src="{{ route('companies.image',[$site->public_id,$main->public_id,'podglad']) }}" alt="" width="360" height="210" loading="lazy">@endif
                                    <div><h3>{{ $item['title'] }}</h3><p class="meta">{{ $locations[$item['location_id'] ?? 0] ?? '' }} {{ $item['completed_on'] ?? '' }}</p></div>
                                </a></article>
                            @empty<p class="meta">Brak realizacji w tej kategorii.</p>@endforelse
                        </div>
                    </section>
                @endif
                @if($gallery->isNotEmpty())<section class="panel company-panel" id="galeria"><h2>Galeria</h2>@include('companies.photos',['photos'=>$gallery])</section>@endif
                @if($entries->has('branch'))
                    <section class="panel company-panel" id="oddzialy"><h2>Oddziały</h2><div class="company-tile-grid">
                        @foreach($entries->get('branch') as $entry)@php($item = \App\Modules\Companies\CompanyData::decode($entry->public_data))
                            <article class="company-tile"><div><h3>{{ $item['title'] }}</h3><p>{{ $locations[$item['location_id'] ?? 0] ?? '' }}
                                @if(!empty($item['show_address']) && !empty($item['address']))· {{ $item['address'] }}@endif</p>
                                @if(!empty($item['show_address']) && isset($item['lat'],$item['lng']))<p class="meta">Współrzędne oddziału · {{ $item['lat'] }}, {{ $item['lng'] }}</p>@endif
                                @if(!empty($item['description']))<p class="meta">{{ $item['description'] }}</p>@endif
                                @foreach($services->whereIn('public_id',$item['services'] ?? []) as $branchService)
                                    <p><a class="text-link" href="{{ route('companies.detail', [\App\Modules\Companies\CompanyData::slug($site),$branchService->public_id]) }}">{{ \App\Modules\Companies\CompanyData::decode($branchService->public_data)['title'] }}</a></p>
                                @endforeach
                                @if(!empty($item['phone']))<a class="text-link" href="tel:{{ $item['phone'] }}">{{ $item['phone'] }}</a>@endif
                                @if(!empty($item['contact']))<p class="meta">Kontakt · {{ $item['contact'] }}</p>@endif
                                @if($branchHours = \App\Modules\Companies\CompanyHours::status($item))<p class="meta">{{ $branchHours }}</p>@endif
                                @foreach(($item['hours_mode'] ?? null) === 'schedule' ? ($item['weekly'] ?? []) : [] as $weekday=>$times)<p class="meta">{{ \App\Modules\Companies\CompanyHours::DAYS[$weekday] }} · {{ $times ? \App\Modules\Companies\CompanyHours::text($times) : 'Zamknięte' }}</p>@endforeach
                            </div></article>
                        @endforeach
                    </div></section>
                @endif
                @if($listings->isNotEmpty())
                    <section class="panel company-panel" id="oferty"><h2>Aktualne ogłoszenia</h2><div class="company-tile-grid">
                        @foreach($listings as $offer)<article class="company-tile"><a href="{{ $offer->url() }}">
                            @if($offer->coverUrl())<img src="{{ $offer->coverUrl() }}" alt="" width="280" height="155" loading="lazy">@endif
                            <div><h3>{{ $offer->title }}</h3><p>{{ $offer->priceLabel() }}</p></div>
                        </a></article>@endforeach
                    </div></section>
                @endif
                <section class="panel company-panel" id="opinie">
                    <div class="section-head"><div><h2>Opinie klientów</h2><p class="meta"><a class="text-link" href="{{ route('companies.policy') }}">Jak sprawdzamy opinie</a></p></div>
                        <x-ui.button :href="route('companies.review',$site->public_id)" secondary>Wystaw opinię</x-ui.button></div>
                    @if($avg)
                        <div class="company-reputation">
                            <div><strong>{{ $avg }}</strong>/5 <p>{{ $site->rating_count }} opinii</p>
                                <p class="meta">Odpowiedzi firmy · {{ round(100*($reputation['answered'] ?? 0)/$site->rating_count) }}%</p>
                                @if(!empty($reputation['recent']))<p class="meta">Najnowsza · {{ \App\Modules\Messaging\MessageViews::time($reputation['recent']) }}</p>@endif</div>
                            <div>@for($pole=5;$pole>0;$pole--)<div class="company-rating-scale"><span>{{ $pole }} ★</span><meter min="0" max="{{ $site->rating_count }}" value="{{ $reputation['distribution'][$pole] ?? 0 }}" aria-label="Liczba ocen {{ $pole }}"></meter><span>{{ $reputation['distribution'][$pole] ?? 0 }}</span></div>@endfor</div>
                            <div>@foreach($reputation['scores'] ?? [] as $key=>$score)<p>{{ \App\Modules\Companies\CompanyReviews::SCORES[$key] }} · {{ number_format($score,1,',','') }}</p>@endforeach</div>
                        </div>
                    @endif
                    @forelse($reviews as $item)
                        <article class="company-review-row">
                            <header><h3>{{ $item->author }}</h3><p class="company-score"><x-ui.icon name="star" :size="17" /> {{ $item->rating }}/5</p></header>
                            <p class="meta">{{ \App\Modules\Companies\CompanyReviews::BASIS[$item->basis] }} · {{ \App\Modules\Messaging\MessageViews::time($item->published_at) }}</p>
                            <p class="company-text">{{ $item->body }}</p>
                            @include('companies.photos',['photos'=>$reviewAssets->get($item->id,collect())])
                            @if($item->answer)<blockquote class="company-answer"><strong>Odpowiedź firmy</strong><p class="company-text">{{ $item->answer }}</p></blockquote>@endif
                            <a class="text-link" href="{{ route('companies.report',[$site->public_id,'kind'=>'review_report','review'=>$item->public_id]) }}">Zgłoś opinię</a>
                        </article>
                    @empty<p class="meta">Ta firma nie ma jeszcze opublikowanych opinii.</p>@endforelse
                    @include('messages.cursor',['pages'=>$reviews])
                </section>
                @if($related->isNotEmpty())<section class="panel company-panel"><h2>Podobne firmy</h2><ul class="company-link-list">@foreach($related as $other)
                    <li><a href="{{ \App\Modules\Companies\CompanyData::url($other) }}">{{ $other->name }}</a></li>@endforeach</ul></section>@endif
            </div>
            <aside class="company-profile-side" aria-label="Kontakt i dostępność">
                <section class="panel company-panel company-contact" id="kontakt" data-company-track="{{ route('companies.track',$site->public_id) }}" data-company-csrf="{{ csrf_token() }}">
                    <h2>Kontakt</h2>
                    <div class="company-contact-actions">
                        <x-ui.button :href="route('companies.inquiry',[$site->public_id,'mode'=>'quote'])">Poproś o wycenę</x-ui.button>
                        <x-ui.button :href="route('companies.inquiry',[$site->public_id,'mode'=>'chat'])" secondary>Napisz do firmy</x-ui.button>
                        @if(!empty($data['phone']))<a class="btn secondary" href="tel:{{ $data['phone'] }}" data-company-event="phone">Zadzwoń · {{ $data['phone'] }}</a>@endif
                    </div>
                    @if(!empty($data['email']))<p><a class="text-link" href="mailto:{{ $data['email'] }}">{{ $data['email'] }}</a></p>@endif
                    @if(!empty($data['website']))<p><a class="text-link" href="{{ $data['website'] }}" rel="external nofollow noopener" data-company-event="website">Strona internetowa</a></p>@endif
                    @if(!empty($data['social']))<p><a class="text-link" href="{{ $data['social'] }}" rel="external nofollow noopener">Profil społecznościowy</a></p>@endif
                    @if(!empty($data['address']))<p>{{ $data['address'] }}</p>@endif
                    @if(!empty($data['areas']) || !empty($data['coverage']) || !empty($data['radius_km']))
                        <h3>Obszar obsługi</h3>
                        @if(!empty($data['areas']))<p class="meta">{{ collect($data['areas'])->map(fn($id)=>$locations[$id] ?? null)->filter()->implode(', ') }}</p>@endif
                        @if(!empty($data['coverage']))<p class="meta">{{ $data['coverage'] }}</p>@endif
                        @if(!empty($data['radius_km']))<p class="meta">Dojazd do {{ $data['radius_km'] }} km</p>@endif
                    @endif
                    <div class="company-contact-links">
                        @auth<form method="post" action="{{ route('companies.favorite',$site->public_id) }}">@csrf
                            <button class="text-link" name="action" value="{{ $available ? 'remove' : 'add' }}">{{ $available ? 'Usuń z ulubionych' : 'Dodaj do ulubionych' }}</button>
                        </form>
                        @else<a class="text-link" href="{{ route('login') }}">Zaloguj się, by zapisać firmę</a>@endauth
                        <button class="text-link" type="button" data-company-share>Udostępnij wizytówkę</button><span class="meta" data-company-share-status role="status"></span>
                        <a class="text-link" href="{{ route('companies.report',$site->public_id) }}">Zgłoś nadużycie</a>
                        <a class="text-link" href="{{ route('companies.report',[$site->public_id,'kind'=>'ownership']) }}">Zgłoś prawa do wizytówki</a>
                    </div>
                </section>
                @if($days || !empty($data['weekly']))
                    <section class="panel company-panel"><h2>Godziny otwarcia</h2>
                        @if($days)<p class="company-verified">{{ $days }}</p>@endif
                        <dl class="company-hours">@foreach(($data['hours_mode'] ?? null) === 'schedule' ? ($data['weekly'] ?? []) : [] as $day=>$times)
                            <div><dt>{{ \App\Modules\Companies\CompanyHours::DAYS[$day] }}</dt><dd>{{ $times ? \App\Modules\Companies\CompanyHours::text($times) : 'Zamknięte' }}</dd></div>
                        @endforeach</dl>
                        @if(!empty($data['holidays']))<h3>Wyjątki</h3><dl class="company-hours">
                            @foreach($data['holidays'] as $date=>$times)<div><dt>{{ $date }}</dt><dd>{{ $times ? \App\Modules\Companies\CompanyHours::text($times) : 'Zamknięte' }}</dd></div>@endforeach
                        </dl>@endif
                    </section>
                @endif
                <section class="panel company-panel"><h2>Weryfikacja</h2><p class="meta">Potwierdzony adres e-mail konta</p>
                    @foreach($checks as $check) <p class="meta">{{ \App\Modules\Companies\CompanyCases::CHECKS[$check] }}</p>@endforeach
                    @unless($verified)<p class="meta">Firma bez pełnego potwierdzenia tożsamości.</p>@endunless
                </section>
            </aside>
        </div>
        @if($site->lat !== null && $site->lng !== null && config('search.maps.enabled'))
            @include('companies.map',['mapUrl'=>route('companies.map',['firma'=>$site->public_id]),'mapName'=>'Firma na mapie','origin'=>[(float)$site->lat,(float)$site->lng]])
        @endif
        @unless($plan['rules']['hide_ads'])<x-ui.ad-slot placement="company-profile-inline" :context="['category'=>(int)$site->category_id,'location'=>(int)$site->location_id]" />@endunless
        @if(config('portal.seo.index'))<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($structure) !!}</script>@endif
    </div>
</x-layouts.public>
