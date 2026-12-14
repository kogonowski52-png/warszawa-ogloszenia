@php($financeRoute = request()->routeIs('guest.finance.*') ? 'guest.finance.' : 'finance.')
<x-layouts.account title="Szczegóły zamówienia" focus-mode>
    <section class="panel finance-form finance-result" data-state="{{ $sale->status }}">
        <div class="finance-heading">
            <div><h2>{{ \App\Modules\Finance\ShopController::STATES[$sale->status] }}</h2><p class="finance-code">{{ $sale->number }}</p></div>
            @if($sale->mode !== 'LIVE')<span class="finance-mode">{{ $sale->mode }}</span>@endif
        </div>
        @if($sale->status === 'pending' || $sale->status === 'verifying')
            <p>Termin płatności {{ \App\Modules\Messaging\MessageViews::time($sale->expires_at) }}. Po powrocie od operatora sprawdź status zamówienia.</p>
        @endif
        <div class="finance-actions">
            @if($canPay)<x-ui.button :href="route($financeRoute.'pay', $sale->public_id)">Przejdź do płatności</x-ui.button>@endif
            @if(in_array($sale->status, ['pending','paid','verifying','fulfilling'], true))
                <x-ui.button :href="route($financeRoute.'order', $sale->public_id)" secondary>Odśwież status</x-ui.button>
            @endif
            <a class="text-link" href="{{ route(request()->routeIs('guest.finance.*') ? 'guest.index' : 'finance.orders') }}">Moje zamówienia</a>
        </div>
    </section>
    <div class="finance-layout">
        <div>
            <section class="panel finance-form finance-section">
                <h2>Zakupione produkty</h2>
                <ul class="finance-list">@foreach($items as $item)
                    <li><div class="finance-heading"><strong>{{ $item->name }} × {{ $item->quantity }}</strong><span>{{ \App\Modules\Finance\Finance::zl($item->gross) }}</span></div></li>
                @endforeach</ul>
                @if($sale->delivery_status === 'done')<p class="meta">Uprawnienia są już dostępne w powiązanym module portalu.</p>@endif
            </section>
            @if($canRead)
                <section class="panel finance-form finance-section">
                    <h2>Dokumenty</h2>
                    <ul class="finance-list">@forelse($docs as $doc)
                        <li><strong>{{ \App\Modules\Finance\Documents::LABELS[$doc->kind] }}</strong><p class="meta finance-code">{{ $doc->number }}</p>
                            @if(!$doc->ksef_required || $doc->ksef_number)
                                <div class="finance-actions"><a class="text-link" href="{{ route($financeRoute.'document', [$sale->public_id, $doc->public_id, 'pdf']) }}">Pobierz PDF</a>
                                @if(in_array($doc->kind, ['invoice','correction'], true))<a class="text-link" href="{{ route($financeRoute.'document', [$sale->public_id, $doc->public_id, 'xml']) }}">XML</a>@endif
                                @if($doc->ksef_state === 'accepted')<a class="text-link" href="{{ route($financeRoute.'document', [$sale->public_id, $doc->public_id, 'upo']) }}">UPO</a>@endif</div>
                            @else<p class="meta">W trakcie obsługi w KSeF</p>@endif
                        </li>
                    @empty<li>Dokumenty pojawią się po przetworzeniu zamówienia.</li>@endforelse</ul>
                    @if($sale->status === 'pending')
                        <form method="post" action="{{ route($financeRoute.'proforma', $sale->public_id) }}">@csrf <x-ui.button type="submit" secondary>Utwórz pro formę</x-ui.button></form>
                    @endif
                </section>
                <section class="panel finance-form finance-section">
                    <h2>Reklamacje i zwroty</h2>
                    <ul class="finance-list">
                    @foreach($refunds as $refund)
                        <li>{{ \App\Modules\Finance\Finance::zl($refund->gross) }} · {{ ['requested'=>'Wniosek złożony','approved'=>'Zatwierdzony','sending'=>'Przekazany operatorowi','pending'=>'Przetwarzanie','confirmed'=>'Zakończony','rejected'=>'Odrzucony','review'=>'Wymaga wyjaśnienia'][$refund->state] }}</li>
                    @endforeach
                    @foreach($claims as $claim)
                        <li><strong>{{ $claim->kind === 'withdrawal' ? 'Odstąpienie' : 'Reklamacja' }}</strong> · {{ ['open'=>'Otwarta','review'=>'Rozpatrywana','resolved'=>'Rozstrzygnięta','rejected'=>'Odrzucona'][$claim->state] }}
                        @foreach($claimMessages[$claim->id] ?? [] as $message)<p>{{ \App\Modules\Finance\Finance::unseal($message->body_cipher)['text'] }}</p>@endforeach</li>
                    @endforeach
                    </ul>
                    <details class="finance-details"><summary>Zgłoś reklamację lub odstąpienie</summary>
                        <form class="account-form" method="post" action="{{ route($financeRoute.'claim', $sale->public_id) }}">@csrf
                            <label>Rodzaj zgłoszenia <select name="kind"><option value="complaint">Reklamacja</option><option value="withdrawal">Odstąpienie</option></select></label>
                            <label>Opis <textarea name="body" maxlength="1800" required></textarea></label>
                            <x-ui.button type="submit">Wyślij zgłoszenie</x-ui.button>
                        </form>
                    </details>
                    @if($sale->captured_payment_id && $sale->gross > $sale->refunded + $sale->reserved_refund)
                        <details class="finance-details"><summary>Poproś o zwrot</summary>
                            <form class="account-form" method="post" action="{{ route($financeRoute.'refund', $sale->public_id) }}">@csrf
                                <input type="hidden" name="key" value="{{ \Illuminate\Support\Str::uuid() }}">
                                <x-ui.field name="gross" type="number" min="1" :max="$sale->gross - $sale->refunded - $sale->reserved_refund" label="Kwota zwrotu w groszach" required />
                                <label>Powód <textarea name="reason" maxlength="900" required></textarea></label>
                                <x-ui.button type="submit">Złóż wniosek</x-ui.button>
                            </form>
                        </details>
                    @endif
                </section>
            @endif
        </div>
        @include('finance.totals', ['quote' => (array) $sale, 'totalLabel' => 'Brutto zamówienia'])
    </div>
</x-layouts.account>
