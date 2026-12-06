@props(['listing', 'highlights' => [], 'promotion' => null, 'eager' => false])
@php
    $url = $promotion ? \App\Modules\Monetization\PromotionAnalytics::url($promotion) : $listing->url();
    $favorite = in_array($listing->id, $premiumFavorites, true);
    $image = $listing->coverUrl();
    $kind = $listing->company_site_id || $listing->company_id ? 'Firma' : 'Osoba prywatna';
    $shown = 0;
    $values = $listing->parameters ?? [];
@endphp
<article @class(['listing-card', 'p-card', 'p-card-'.$listing->kind, 'mon-card--promoted' => $promotion])
    @if($promotion) data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promotion) }}" data-mon-csrf="{{ csrf_token() }}" @endif>
    <div class="p-card-image">
        <a href="{{ $url }}" aria-hidden="true" tabindex="-1" @if($promotion)rel="sponsored"@endif>
            @if($image)
                <img src="{{ $image }}" @if($listing->coverImage) srcset="{{ $listing->coverImage->srcset($listing) }}" sizes="(max-width: 339px) 90vw, (max-width: 699px) 46vw, (max-width: 1179px) 30vw, 360px" @endif
                    width="480" height="320" alt="" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
            @else
                <span class="p-card-placeholder"><x-ui.icon name="image" :size="28" /></span>
            @endif
        </a>
        @if($promotion)<span class="p-promo">{{ $promotion->variant === 'bump' ? 'Podbite' : 'Promowane' }}</span>@endif
        <form action="{{ route($favorite ? 'favorites.remove' : 'favorites.add', $listing->public_id) }}" method="post">
            @csrf @if($favorite)@method('DELETE')@endif
            <button type="submit" class="p-favorite" aria-label="{{ $favorite ? 'Usuń z ulubionych' : 'Dodaj do ulubionych' }} — {{ $listing->title }}" @if($favorite)aria-pressed="true"@endif><x-ui.icon name="heart" :size="20" /></button>
        </form>
    </div>
    <div class="p-card-body">
        <p class="p-card-category">{{ $listing->category->name }}</p>
        <h3><a href="{{ $url }}" @if($promotion)rel="sponsored"@endif>{{ $listing->title }}</a></h3>
        <p class="p-card-price">{{ $listing->priceLabel() }}</p>
        <div class="p-card-meta">
            <span><x-ui.icon name="pin" :size="15" /> {{ $listing->location?->name }}</span>
            <time datetime="{{ $listing->published_at->toAtomString() }}">{{ $listing->published_at->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM') }}</time>
        </div>
        <div class="p-card-specs">
            <span>{{ $kind }}</span>
            @foreach($highlights as $key => $field)
                @continue(empty($field['card']) || empty($field['visible']) || !isset($values[$key]) || !is_scalar($values[$key]))
                @break($shown >= 2)
                <span>{{ $field['options'][(string)$values[$key]] ?? (is_bool($values[$key]) ? ($values[$key] ? 'Tak' : 'Nie') : $values[$key]) }}{{ !empty($field['unit']) ? ' '.$field['unit'] : '' }}</span>
                @php($shown++)
            @endforeach
        </div>
    </div>
</article>
