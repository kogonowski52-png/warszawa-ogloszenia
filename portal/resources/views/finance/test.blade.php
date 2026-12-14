<x-layouts.account title="Płatność testowa" focus-mode>
    <section class="panel finance-form">
        <span class="finance-mode">AUTOMATED_TEST</span>
        <h2>Potwierdzenie operatora testowego</h2>
        <p>{{ $sale->number }} · {{ \App\Modules\Finance\Finance::zl($sale->gross) }}</p>
        <form method="post" action="{{ route(request()->routeIs('guest.finance.*') ? 'guest.finance.test.confirm' : 'finance.test.confirm', $sale->public_id) }}">@csrf
            <x-ui.button type="submit">Potwierdź płatność testową</x-ui.button>
        </form>
    </section>
</x-layouts.account>
