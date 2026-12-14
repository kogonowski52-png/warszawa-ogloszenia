@php
    $definition = \App\Modules\Finance\Finance::decode($product->delivery);
    $targetType = \App\Modules\Monetization\Catalogue::target($product->kind, $definition);
    $price = $prices->get($product->id);
    $months = $definition['months'] ?? 0;
    $promo = in_array($product->kind, ['listing_promo','company_promo'], true);
    $service = ($definition['variant'] ?? null) === 'service';
    $canAdd = $targetType === 'personal' || match($targetType) {
        'category' => $categories->isNotEmpty(),
        'listing' => $listings->contains(fn ($item) => $promo
            ? in_array($item->status, ['published','awaiting_moderation','approved'], true)
            : $item->publication_intent === $product->kind && in_array($item->status, ['draft','awaiting_payment','needs_changes','expired'], true)),
        default => $sites->contains(fn ($item) => (!$promo || $item->state === 'published') && (!$service || $services->contains('company_id',$item->id))),
    };
@endphp
<article class="panel finance-card mon-product">
    <h3>{{ $product->name }}</h3>
    <p class="meta">{{ $product->description }}</p>
    @if($price)
        <p class="finance-price">{{ \App\Modules\Finance\Finance::zl($price->gross) }} <small>brutto</small></p>
        <p class="meta">{{ \App\Modules\Finance\Finance::zl(\App\Modules\Finance\Finance::rounded($price->gross * 10000, 10000 + $price->basis_points)) }} netto
            @if($months > 0) · {{ \App\Modules\Finance\Finance::zl(\App\Modules\Finance\Finance::rounded($price->gross,$months)) }} brutto w przeliczeniu na miesiąc @endif
        </p>
    @else
        <p class="meta">Cena zależy od wybranej kategorii lub konta.</p>
    @endif
    @if($available)
        @auth
            @if($canAdd)
                <form method="post" class="account-form" action="{{ route('finance.cart.add') }}">
                    @csrf
                    <input type="hidden" name="sku" value="{{ $product->sku }}">
                    <input type="hidden" name="quantity" value="1">
                    @unless($targetType === 'personal')
                    <label for="mon-target-{{ $product->id }}">{{ ['listing'=>'Ogłoszenie','category'=>'Kategoria','company'=>'Firma'][$targetType] }}</label>
                    <select id="mon-target-{{ $product->id }}" name="target" required>
                        <option value="">Wybierz z listy</option>
                        @if($targetType === 'listing')
                            @foreach($listings as $item)
                                @continue($promo ? !in_array($item->status,['published','awaiting_moderation','approved'],true)
                                    : $item->publication_intent !== $product->kind || !in_array($item->status,['draft','awaiting_payment','needs_changes','expired'],true))
                                <option value="{{ $item->public_id }}" @selected($target === $item->public_id)>{{ $item->working()['title'] ?: 'Nowe ogłoszenie' }}</option>
                            @endforeach
                        @elseif($targetType === 'category')
                            @foreach($categories as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach
                        @else
                            @foreach($sites as $item)
                                @continue($promo && $item->state !== 'published')
                                <option value="{{ $item->public_id }}" @selected($target === $item->public_id)>{{ $item->name }}</option>
                            @endforeach
                        @endif
                    </select>
                    @endunless
                    @if($service)
                        <label for="mon-service-{{ $product->id }}">Opublikowana usługa</label>
                        <select id="mon-service-{{ $product->id }}" name="service" required>
                            <option value="">Wybierz usługę tej firmy</option>
                            @foreach($services as $item)<option value="{{ $item->public_id }}">{{ $item->title }}</option>@endforeach
                        </select>
                    @endif
                    @if($promo)
                        <label for="mon-start-{{ $product->id }}">Preferowany start w {{ $installation->cityLocative }} <span class="meta">(opcjonalnie)</span></label>
                        <input id="mon-start-{{ $product->id }}" type="datetime-local" name="start">
                    @endif
                    <x-ui.button type="submit">{{ $product->kind === 'subscription' ? 'Wybierz okres' : 'Dodaj do koszyka' }}</x-ui.button>
                </form>
            @else
                <a class="text-link" href="{{ route($targetType === 'listing' ? 'listings.mine' : 'business.index') }}">{{ $targetType === 'listing' ? 'Przejdź do moich ogłoszeń' : 'Otwórz panel firmy' }}</a>
            @endif
        @else
            <x-ui.button :href="route('login')" secondary>Zaloguj się, aby kupić</x-ui.button>
        @endauth
    @endif
</article>
