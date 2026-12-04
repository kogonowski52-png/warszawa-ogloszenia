<section class="panel finance-summary" aria-label="Podsumowanie cenowe">
    <h2>Podsumowanie</h2>
    <dl>
        @if($quote['discount'] > 0)<div><dt>Rabat brutto</dt><dd>−{{ \App\Modules\Finance\Finance::zl($quote['discount']) }}</dd></div>@endif
        <div><dt>Netto</dt><dd>{{ \App\Modules\Finance\Finance::zl($quote['net']) }}</dd></div>
        <div><dt>VAT</dt><dd>{{ \App\Modules\Finance\Finance::zl($quote['tax']) }}</dd></div>
        <div class="finance-total"><dt>{{ $totalLabel ?? 'Do zapłaty' }}</dt><dd>{{ \App\Modules\Finance\Finance::zl($quote['gross']) }}</dd></div>
    </dl>
    @if($checkoutLink ?? false)<x-ui.button :href="route('finance.checkout')">Przejdź do płatności</x-ui.button>@endif
</section>
