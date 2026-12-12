@if($appearance['categories'])
    <nav class="premium-category-strip" aria-label="Kategoria ogłoszenia">
        @foreach($appearance['categories'] as $slug)
            @continue($slug !== 'zlecenia' && !$categories->has($slug))
            <a @class(['premium-category','premium-category-lead'=>$slug==='uslugi']) href="{{ $slug === 'zlecenia' ? route('jobs.index') : route('catalog.category',$slug) }}">
                <img src="{{ asset('assets/premium/category-'.$slug.'.webp') }}" width="280" height="168" alt="" loading="lazy" decoding="async">
                <span class="premium-category-caption">
                    <strong>{{ \App\Modules\Core\Appearance::CATEGORIES[$slug] }}</strong>
                    <small>{{ number_format($slug === 'zlecenia' ? $figures['jobs'] : ($figures['categories'][$slug] ?? 0), 0, ',', ' ') }} {{ $slug === 'zlecenia' ? 'zleceń' : 'ofert' }}</small>
                </span>
            </a>
        @endforeach
    </nav>
@endif
