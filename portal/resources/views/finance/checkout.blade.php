<x-layouts.account title="Podsumowanie zakupu" focus-mode>
    <div class="finance-layout">
        <section class="panel finance-form">
            <div class="finance-heading"><h2>Dane zamówienia</h2><a class="text-link" href="{{ isset($guestListing) ? route('guest.listing.panel', $guestListing->public_id) : route('finance.cart') }}">{{ isset($guestListing) ? 'Wróć do ogłoszenia' : 'Edytuj koszyk' }}</a></div>
            <form method="post" action="{{ isset($guestListing) ? route('guest.finance.place', [$guestListing->public_id, $guestSku]) : route('finance.place') }}" class="account-form">
                @csrf
                <input type="hidden" name="key" value="{{ $key }}"><input type="hidden" name="quote" value="{{ $quote['hash'] }}">
                <fieldset>
                    <legend>Nabywca</legend>
                    <div class="finance-fields">
                        <label>Rodzaj nabywcy
                            <select name="buyer[kind]" required>
                                <option value="private" @selected(($buyer['kind'] ?? '') !== 'company')>Konsument</option>
                                <option value="company" @selected(($buyer['kind'] ?? '') === 'company')>Firma</option>
                            </select>
                        </label>
                        <label>Imię i nazwisko lub nazwa <input name="buyer[name]" value="{{ $buyer['name'] ?? '' }}" required maxlength="160" autocomplete="name"></label>
                        <label>NIP dla firmy <input name="buyer[nip]" value="{{ $buyer['nip'] ?? '' }}" inputmode="numeric" pattern="[0-9]{10}" maxlength="10"></label>
                        <label>Ulica i numer <input name="buyer[line]" value="{{ $buyer['line'] ?? '' }}" required maxlength="160" autocomplete="street-address"></label>
                        <label>Kod pocztowy <input name="buyer[postal]" value="{{ $buyer['postal'] ?? '' }}" required maxlength="6" pattern="[0-9]{2}-[0-9]{3}" autocomplete="postal-code"></label>
                        <label>Miejscowość <input name="buyer[city]" value="{{ $buyer['city'] ?? '' }}" required maxlength="100" autocomplete="address-level2"></label>
                    </div>
                </fieldset>
                @if(! isset($guestListing))
                    <label class="finance-choice"><input type="checkbox" name="save" value="1"> Zapisz dane do kolejnego zakupu</label>
                @endif
                @if($quote['gross'] > 0)
                    <fieldset><legend>Operator płatności</legend>
                        <div class="finance-fields">
                            @forelse($operators as $code => $label)
                                <label class="finance-choice"><input type="radio" name="operator" value="{{ $code }}" required @checked($preferredOperator === $code || count($operators) === 1)> {{ $label }}</label>
                            @empty<p role="status">Brak dostępnego operatora płatności.</p>@endforelse
                        </div>
                        @if($operators && $quote['mode'] !== 'AUTOMATED_TEST')<p class="meta">Dostępne metody, takie jak BLIK, karta lub przelew, wybierzesz na stronie operatora.</p>@endif
                    </fieldset>
                @endif
                <label class="finance-choice"><input type="checkbox" name="terms" value="1" required>
                    <span>Akceptuję <a class="text-link" href="{{ $quote['seller']['terms_url'] }}">warunki zakupu</a> w wersji {{ $quote['seller']['terms_version'] }}.</span>
                </label>
                <label class="finance-choice"><input type="checkbox" name="immediate" value="1" required>
                    <span>Proszę o rozpoczęcie świadczenia po rozliczeniu zamówienia. Zapoznałem się z warunkami odstąpienia i skutkami pełnego wykonania usługi.</span>
                </label>
                @if($quote['gross'] === 0 || $operators)
                    <x-ui.button type="submit">{{ $quote['gross'] > 0 ? 'Zamawiam z obowiązkiem zapłaty' : 'Potwierdź bezpłatne zamówienie' }}</x-ui.button>
                @endif
            </form>
        </section>
        <aside>
            @include('finance.totals')
            <section class="panel finance-form finance-section">
                <h2>Zakup</h2>
                <ul class="finance-list">
                    @foreach($quote['items'] as $item)<li><strong>{{ $item['name'] }}</strong><p class="meta">Ilość {{ $item['quantity'] }}</p></li>@endforeach
                </ul>
                <p class="meta">Realizacja zwykle zaczyna się w ciągu kilku minut od potwierdzenia płatności. Status zamówienia sprawdzisz w panelu.</p>
            </section>
        </aside>
    </div>
</x-layouts.account>
