@if($placements->isNotEmpty())
    <section class="mon-sponsored" aria-label="Promowane ogłoszenia">
        <h2>Promowane ogłoszenia</h2>
        <div class="listing-grid">
            @foreach($placements as $placement)
                <x-market.card :listing="$placement['item']" :promotion="$placement['promo']" />
            @endforeach
        </div>
    </section>
@endif
