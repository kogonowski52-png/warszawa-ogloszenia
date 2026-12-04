<x-layouts.account title="Koszyk" focus-mode>
    <div class="finance-layout">
        <div>
            <section class="panel finance-form finance-section">
                <div class="finance-heading"><div><h2>Wybrane produkty</h2><p>Ceny i dostępność sprawdzamy przy złożeniu zamówienia.</p></div><a class="text-link" href="{{ route('finance.shop') }}">Wróć do sklepu</a></div>
                @if($problem)<p class="system-alert" role="alert">{{ $problem }}</p>@endif
                <ul class="finance-list">
                    @forelse($cart['lines'] as $key => $line)
                        @php($item = isset($quote['positions'][$key]) ? $quote['items'][$quote['positions'][$key]] : null)
                        <li>
                            <div class="finance-heading">
                                <div><strong>{{ $item['name'] ?? $line['sku'] }}</strong><p class="meta">Ilość {{ $line['quantity'] }}</p></div>
                                @if($item)<strong>{{ \App\Modules\Finance\Finance::zl($item['gross']) }}</strong>@endif
                            </div>
                            <form method="post" action="{{ route('finance.cart.update') }}" class="finance-actions">
                                @csrf <input type="hidden" name="line" value="{{ $key }}">
                                @if($line['sku'] !== 'publication')
                                    <label>Ilość <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="1" max="10"></label>
                                    <x-ui.button type="submit" secondary>Aktualizuj</x-ui.button>
                                @endif
                                <x-ui.button type="submit" name="quantity" value="0" formnovalidate secondary>Usuń</x-ui.button>
                            </form>
                        </li>
                    @empty<li>Koszyk jest pusty.</li>@endforelse
                </ul>
            </section>
            @if($cart['lines'])
                <section class="panel finance-form finance-section">
                    <h2>Kody rabatowe</h2>
                    <form method="post" action="{{ route('finance.cart.coupon') }}" class="account-form">
                        @csrf <x-ui.field name="codes" label="Wpisz kod. Kilka kodów oddziel przecinkiem" :value="implode(', ', $cart['codes'])" maxlength="100" />
                        <x-ui.button type="submit" secondary>Zastosuj</x-ui.button>
                    </form>
                </section>
            @endif
        </div>
        @if($quote)
            @include('finance.totals', ['checkoutLink' => true])
        @endif
    </div>
</x-layouts.account>
