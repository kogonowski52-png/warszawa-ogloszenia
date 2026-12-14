<x-layouts.public :title="$seo['title']" :description="$seo['description']" :canonical="$seo['canonical']" :image="$seo['image']"
    :og-title="$seo['og_title'] ?? null" :og-description="$seo['og_description'] ?? null" :noindex="$preview || !$article->is_indexable">
    @if(!$preview && $article->is_indexable)
        <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    <div class="wrap cms-page">
        @include('cms.nav')
        @if($preview)<div class="cms-callout" role="status">Prywatny podgląd wersji {{ $article->version }}. <a class="text-link" href="{{ route('admin.cms.edit',$article->public_id) }}">Wróć do edytora</a></div>@endif
        @php($adContext = ['category'=>$article->catalog_category_id,'location'=>$article->location_id,'view'=>'editorial'])
        @if($ads)<x-ui.ad-slot :placement="$article->section === 'poradniki' ? 'cms-article-inline' : 'cms-guide-inline'" :context="$adContext" />@endif
        <header class="cms-article-head">
            <div class="cms-meta">
                @if($article->type === 'sponsored')<strong class="cms-mark">Artykuł sponsorowany</strong>
                @else<span>{{ \App\Modules\Cms\Cms::TYPES[$article->type][0] }}</span>@endif
                @if($sponsor)<span>Materiał reklamowy · {{ $sponsor }}</span>@endif
                @if(!empty($body['demo']))<span class="cms-mark">Materiał demonstracyjny</span>@endif
                @if($article->category_slug)<a href="{{ route('cms.topic',$article->category_slug) }}">{{ $article->category }}</a>@endif
            </div>
            <h1>{{ $article->title }}</h1>
            @if(!empty($body['subtitle']))<p class="cms-subtitle">{{ $body['subtitle'] }}</p>@endif
            @if(!empty($body['lead']))<p class="cms-lead">{{ $body['lead'] }}</p>@endif
            <div class="cms-byline">
                @if($author)<a href="{{ route('cms.author',$author->slug) }}">@if($author->avatar)<img src="{{ route('cms.media',[$author->avatar,320]) }}" width="38" height="38" alt="">@endif <strong>{{ $author->display_name }}</strong></a>@endif
                @if(!empty($article->first_published_at))
                    <time datetime="{{ substr($article->first_published_at,0,10) }}">{{ \App\Modules\Advertising\Ads::warsaw($article->first_published_at,'d.m.Y') }}</time>
                    @if(substr($article->updated_content_at,0,10) > substr($article->first_published_at,0,10))<span>Aktualizacja {{ \App\Modules\Advertising\Ads::warsaw($article->updated_content_at,'d.m.Y') }}</span>@endif
                @endif
                <span>{{ max(1,(int)ceil(preg_match_all('/[\p{L}\p{N}]+/u',\App\Modules\Cms\CmsData::text($body))/210)) }} min czytania</span>
                @if(!$preview)<button data-cms-copy="{{ \App\Modules\Cms\CmsRead::url($article) }}" class="btn secondary" type="button"><x-ui.icon name="arrow" :size="17" /> Kopiuj link</button>@endif
            </div>
        </header>
        <div class="cms-article-grid">
            <article class="cms-body">
                @include('cms.image',['picture'=>$media->get($body['cover'] ?? ''),'leadImage'=>true])
                @if($article->type === 'event' && !empty($body['event']['starts_utc']))
                    <section class="cms-event-data">
                        <h2>{{ \App\Modules\Cms\CmsRead::eventLabel($article) }}</h2>
                        <dl>
                            @foreach(['Termin'=>\App\Modules\Advertising\Ads::warsaw($body['event']['starts_utc']),
                                'Koniec'=>!empty($body['event']['ends_utc']) ? \App\Modules\Advertising\Ads::warsaw($body['event']['ends_utc']) : null,
                                'Miejsce'=>$body['event']['venue'] ?? null,'Adres'=>$body['event']['address'] ?? null,
                                'Organizator'=>$body['event']['organizer'] ?? null,'Wstęp'=>$body['event']['price'] ?? null,
                                'Cykliczność'=>$body['event']['repeat'] ?? null] as $label=>$value)
                                @if($value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                            @endforeach
                        </dl>
                        @if(!empty($body['event']['website']))<a href="{{ $body['event']['website'] }}" rel="noopener noreferrer">Strona wydarzenia</a>@endif
                        @if(!empty($body['event']['tickets']))<a href="{{ $body['event']['tickets'] }}" rel="noopener noreferrer">Informacja o biletach</a>@endif
                    </section>
                @endif
                @if($article->type === 'legal' && !empty($body['legal']['version']))
                    <p class="cms-callout">Wersja {{ $body['legal']['version'] }} · obowiązuje od {{ $body['legal']['effective'] ?? '' }}</p>
                @endif
                @include('cms.blocks')
                @if(!empty($body['sources']))
                    <aside class="cms-sources"><h2>Źródła</h2>
                        <ul>@foreach($body['sources'] as $source)<li><a href="{{ $source['url'] }}" rel="noopener noreferrer{{ $article->type === 'sponsored' ? ' sponsored' : '' }}">{{ $source['name'] }}</a></li>@endforeach</ul>
                    </aside>
                @endif
                @if($tags->isNotEmpty())<nav class="cms-topic-list" aria-label="Tagi">@foreach($tags as $tag)<a href="{{ route('cms.tag',$tag->slug) }}">{{ $tag->label }}</a>@endforeach</nav>@endif
            </article>
            @if($related->isNotEmpty() || $ads)
                <aside class="cms-aside" aria-label="Więcej z redakcji">
                    @if($related->isNotEmpty())<h2>Zobacz też</h2>@include('cms.cards',['articles'=>$related->take(3)])@endif
                    @if($ads)<x-ui.ad-slot placement="cms-article-side" :context="$adContext" />@endif
                </aside>
            @endif
        </div>
        @if($ads)<x-ui.ad-slot placement="cms-topic-inline" :context="$adContext" />@endif
        @if(collect($market)->contains(fn ($group)=>$group->isNotEmpty()))
            <section class="cms-band"><h2>Powiązane oferty i firmy</h2>@include('cms.market')</section>
        @endif
        @if($comments !== null) @include('cms.comments') @endif
        @unless($preview) @include('cms.newsletter-box') @endunless
    </div>
</x-layouts.public>
