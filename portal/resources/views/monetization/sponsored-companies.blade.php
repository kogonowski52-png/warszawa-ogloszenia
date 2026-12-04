@if($placements->isNotEmpty())
    <section class="mon-sponsored" aria-label="Promowane firmy">
        <h2>Promowane firmy</h2>
        <div class="finance-grid">
            @foreach($placements as $placement)
                @php
                    [$companyItem, $promo] = [$placement['item'],$placement['promo']];
                @endphp
                <article class="panel finance-card mon-sponsored-card"
                    data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promo) }}" data-mon-csrf="{{ csrf_token() }}">
                    <span class="mon-label">Sponsorowane</span>
                    <h3><a href="{{ \App\Modules\Monetization\PromotionAnalytics::url($promo) }}" rel="sponsored">{{ $companyItem->name }}</a></h3>
                    @if(isset($locationNames[$companyItem->location_id]))<p class="meta">{{ $locationNames[$companyItem->location_id] }}</p>@endif
                </article>
            @endforeach
        </div>
    </section>
@endif
