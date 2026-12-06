@if(!empty($benefits['listing_promo_units']) || !empty($benefits['company_promo_units']) || !empty($benefits['pro_days']))
    <dl class="facts">
        @if(!empty($benefits['listing_promo_units']))<dt>Jednostki promocji ogłoszeń</dt><dd>{{ $benefits['listing_promo_units'] }}</dd>@endif
        @if(!empty($benefits['company_promo_units']))<dt>Jednostki promocji firmy</dt><dd>{{ $benefits['company_promo_units'] }}</dd>@endif
        @if(!empty($benefits['pro_days']))<dt>Pakiet PRO (dni)</dt><dd>{{ $benefits['pro_days'] }}</dd>@endif
    </dl>
@endif
