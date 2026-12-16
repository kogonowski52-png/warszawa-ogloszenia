@if($key === 'cms-newsletter')
    @include('cms.newsletter-box',['newsletterHeading'=>$block['heading'] ?? null])
@else
    @php
        [$label,$type] = \App\Modules\Cms\CmsHome::SECTIONS[$key];
        $articles = \App\Modules\Cms\CmsHome::content($key,$block);
    @endphp
    @if($articles->isNotEmpty())
        <section class="cms-page cms-home-section">
            <div class="cms-band-heading"><h2>{{ $block['heading'] ?? $label }}</h2>
                <a class="text-link" href="{{ route('cms.index',['section'=>\App\Modules\Cms\Cms::TYPES[$type][1],'typ'=>$type]) }}">Zobacz materiały</a>
            </div>
            @if(($block['layout'] ?? 'grid') === 'list')<div class="cms-feature-stack">@foreach($articles as $item) @include('cms.card') @endforeach</div>
            @else @include('cms.cards') @endif
        </section>
    @endif
@endif
