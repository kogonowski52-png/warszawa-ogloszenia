<x-layouts.public :title="'Sklep '.$installation->name">
    <div class="wrap page">
        <x-ui.breadcrumb label="Sklep" />
        <section class="finance-hero">
            <h1>Sklep {{ $installation->name }}</h1>
            <p>Opłać publikację ogłoszenia, rozszerz wizytówkę firmy lub kup kredyty na giełdzie zleceń.</p>
            <p><a class="text-link" href="{{ route('monetization.prices') }}">Cennik pakietów, promocji i abonamentów</a></p>
            @auth
                <div class="finance-actions">
                    <x-ui.button :href="route('finance.cart')" secondary>Koszyk</x-ui.button>
                    <x-ui.button :href="route('finance.orders')" secondary>Moje zamówienia</x-ui.button>
                </div>
            @endauth
        </section>
        <x-ui.form-feedback />
        @if($mode !== 'LIVE' && $mode !== 'DISABLED')<p><span class="finance-mode">Tryb {{ $mode }}</span></p>@endif
        @if(!$available)<p class="panel finance-form" role="status">Zakupy są chwilowo niedostępne.</p>@endif
        <section class="finance-grid" aria-label="Produkty portalu">
            @foreach($products as $product)
                @php($purchasable = $available && $product->state === 'active')
                <article class="panel finance-card">
                    <x-ui.icon :name="['publication'=>'list', 'company'=>'briefcase', 'leads'=>'chat'][$product->kind]" />
                    <h2>{{ $product->name }}</h2>
                    <p class="meta">{{ $product->description }}</p>
                    @if($product->period_days)<p class="meta">Ważność {{ $product->period_days }} dni</p>@endif
                    @if($purchasable && isset($prices[$product->id]))
                        <p class="finance-price">{{ \App\Modules\Finance\Finance::zl($prices[$product->id]->gross) }} <small class="meta">brutto w cenie podstawowej</small></p>
                    @endif
                    @if($purchasable)
                        @auth
                            @php($targets = $product->kind === 'publication' ? $listings : $sites)
                            @if($targets->isEmpty())
                                @if($product->kind === 'publication')
                                    <a class="text-link" href="{{ route('listings.mine') }}">Przejdź do moich ogłoszeń</a>
                                @else
                                    <a class="text-link" href="{{ route('business.index') }}">Sprawdź dostęp w panelu firmy</a>
                                @endif
                            @else
                            <form method="post" class="account-form" action="{{ route('finance.cart.add') }}">
                                @csrf <input type="hidden" name="sku" value="{{ $product->sku }}"><input type="hidden" name="quantity" value="1">
                                <label for="target-{{ $product->id }}">{{ $product->kind === 'publication' ? 'Wybierz ogłoszenie' : 'Wybierz firmę' }}</label>
                                <select id="target-{{ $product->id }}" name="target" required>
                                    <option value="">Wybierz z listy</option>
                                    @foreach($targets as $resource)
                                        <option value="{{ $resource->public_id }}" @selected($target === $resource->public_id)>{{ ($resource->title ?? $resource->name) ?: 'Nowe ogłoszenie' }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button type="submit">Dodaj do koszyka</x-ui.button>
                            </form>
                            @endif
                        @else
                            <x-ui.button :href="route('login')" secondary>Zaloguj się, aby kupić</x-ui.button>
                        @endauth
                    @endif
                </article>
            @endforeach
        </section>
    </div>
</x-layouts.public>
