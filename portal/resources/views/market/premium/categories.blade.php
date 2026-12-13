@if($appearance['categories'])
    @if(!empty($block['heading']))<h2>{{ $block['heading'] }}</h2>@endif
    <nav class="premium-category-strip" aria-label="Kategoria ogłoszenia">
        @foreach(array_slice($appearance['categories'], 0, (int) ($block['limit'] ?? 10)) as $slug)
            @continue($slug !== 'zlecenia' && !$categories->has($slug))
            <a @class(['premium-category','premium-category-lead'=>$slug==='uslugi']) href="{{ $slug === 'zlecenia' ? route('jobs.index') : route('catalog.category',$slug) }}">
                <img src="{{ \App\Modules\Core\Appearance::mediaUrl($appearance['category_media'][$slug] ?? null, 320) ?? asset('assets/premium/category-'.$slug.'.webp') }}" width="280" height="168" alt="" loading="lazy" decoding="async">
                <span class="premium-category-caption">
                    <strong>{{ \App\Modules\Core\Appearance::CATEGORIES[$slug] }}</strong>
                    <small>{{ number_format($slug === 'zlecenia' ? $figures['jobs'] : ($figures['categories'][$slug] ?? 0), 0, ',', ' ') }} {{ $slug === 'zlecenia' ? 'zleceń' : 'ofert' }}</small>
                </span>
            </a>
        @endforeach
    </nav>
@endif
