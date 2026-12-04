@props(['listing', 'highlights' => [], 'promotion' => null])
<article @class(['listing-card','mon-card--promoted'=>$promotion])
    @if($promotion) data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promotion) }}" data-mon-csrf="{{ csrf_token() }}" @endif>
    @if($listing->coverUrl())
        <img src="{{ $listing->coverUrl() }}" @if($listing->coverImage) srcset="{{ $listing->coverImage->srcset($listing) }}" sizes="(max-width: 700px) 46vw, 290px" @endif alt="" class="listing-cover" width="480" height="292" loading="lazy" decoding="async">
    @endif
    <div class="listing-body">
        @if($promotion)<span class="mon-label">{{ $promotion->variant === 'bump' ? 'Podbite' : 'Promowane' }}</span>@endif
        <div class="meta"><span>{{ $listing->category->name }}</span>
            <time datetime="{{ $listing->published_at->toAtomString() }}">{{ $listing->published_at->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM YYYY') }}</time>
        </div>
        <h3><a href="{{ $promotion ? \App\Modules\Monetization\PromotionAnalytics::url($promotion) : $listing->url() }}" @if($promotion)rel="sponsored"@endif>{{ $listing->title }}</a></h3>
        <p class="price">{{ $listing->priceLabel() }}</p>
        <p class="meta"><x-ui.icon name="pin" :size="15" /> {{ $listing->location->name }}@if($listing->getAttribute('catalog_distance') !== null) · {{ number_format((float) $listing->getAttribute('catalog_distance')/1000,1,',',' ') }} km @endif</p>
        @php
            $shown = 0;
            $values = $listing->parameters ?? [];
        @endphp
        @foreach($highlights as $key=>$field)
            @continue(empty($field['card']) || empty($field['visible']) || !isset($values[$key]) || !is_scalar($values[$key]))
            @break($shown >= 3)
            <span class="card-param">{{ $field['name'] }} · {{ $field['options'][(string)$values[$key]] ?? (is_bool($values[$key]) ? ($values[$key] ? 'Tak' : 'Nie') : $values[$key]) }}{{ !empty($field['unit']) ? ' '.$field['unit'] : '' }}</span>
            @php $shown++; @endphp
        @endforeach
    </div>
</article>
