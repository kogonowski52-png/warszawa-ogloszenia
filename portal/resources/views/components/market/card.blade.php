@props(['listing', 'highlights' => [], 'promotion' => null])
@php
    $url = $promotion ? \App\Modules\Monetization\PromotionAnalytics::url($promotion) : $listing->url();
    $cover = $listing->coverUrl();
    $favorites = once(static fn () => auth()->check()
        ? \Illuminate\Support\Facades\DB::table('listing_favorites')->where('user_id',auth()->id())->pluck('listing_id')->all()
        : session()->get('listings.favorites', []));
    $saved = in_array($listing->id, $favorites, true);
    $shown = 0;
    $values = $listing->parameters ?? [];
@endphp
<article @class(['listing-card','mon-card--promoted'=>$promotion])
    @if($promotion) data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promotion) }}" data-mon-csrf="{{ csrf_token() }}" @endif>
    @if($cover)
        <div class="premium-card-image">
            <a href="{{ $url }}" aria-hidden="true" tabindex="-1" @if($promotion)rel="sponsored"@endif>
                <img src="{{ $cover }}" @if($listing->coverImage) srcset="{{ $listing->coverImage->srcset($listing) }}" sizes="(max-width: 339px) 90vw, (max-width: 700px) 45vw, 25vw" @endif
                     alt="" class="listing-cover" width="480" height="292" loading="lazy" decoding="async">
            </a>
            @if($promotion)<span class="mon-label"><x-ui.icon name="crown" :size="13" /> {{ $promotion->variant === 'bump' ? 'Podbite' : 'Promowane' }}</span>@endif
            <form method="post" action="{{ route($saved ? 'favorites.remove' : 'favorites.add', $listing->public_id) }}">
                @csrf
                @if($saved)@method('DELETE')@endif
                <button type="submit" class="premium-card-favorite" aria-label="{{ $saved ? 'Usuń z ulubionych' : 'Dodaj do ulubionych' }} — {{ $listing->title }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"><x-ui.icon name="heart" :size="18" /></button>
            </form>
        </div>
    @endif
    <div class="listing-body">
        @if($promotion && !$cover)<span class="mon-label">{{ $promotion->variant === 'bump' ? 'Podbite' : 'Promowane' }}</span>@endif
        <p class="meta">{{ $listing->category->name }} @if($listing->company_site_id || $listing->company_id) · Firma @endif</p>
        <h3><a href="{{ $url }}" @if($promotion)rel="sponsored"@endif>{{ $listing->title }}</a></h3>
        <p class="price">{{ $listing->priceLabel() }}</p>
        @foreach($highlights as $key=>$field)
            @continue(empty($field['card']) || empty($field['visible']) || !isset($values[$key]) || !is_scalar($values[$key]))
            @break($shown >= 2)
            <span class="card-param">{{ $field['name'] }} · {{ $field['options'][(string)$values[$key]] ?? (is_bool($values[$key]) ? ($values[$key] ? 'Tak' : 'Nie') : $values[$key]) }}{{ !empty($field['unit']) ? ' '.$field['unit'] : '' }}</span>
            @php($shown++)
        @endforeach
        <div class="premium-card-meta">
            <span><x-ui.icon name="pin" :size="13" /> {{ $listing->location?->name }}@if($listing->getAttribute('catalog_distance') !== null) · {{ number_format((float) $listing->getAttribute('catalog_distance')/1000,1,',',' ') }} km @endif</span>
            <time datetime="{{ $listing->published_at->toAtomString() }}">{{ $listing->published_at->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM YYYY') }}</time>
        </div>
    </div>
</article>
