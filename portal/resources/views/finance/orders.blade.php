<x-layouts.account :title="isset($site) ? 'Rozliczenia firmy · '.$site->name : 'Zakupy i rozliczenia'" focus-mode>
    @if(isset($site))
        <div class="finance-actions">
            <a class="text-link" href="{{ route('business.dashboard', $site->public_id) }}">Panel firmy</a>
            <a class="text-link" href="{{ route('finance.company.csv', $site->public_id) }}">Eksport zamówień CSV</a>
        </div>
        <section class="finance-metrics" aria-label="Uprawnienia firmy">
            <div><strong>{{ $plans['label'] }}</strong>Aktywny pakiet</div>
            <div><strong>{{ $credits['answer'] ?? 0 }}</strong>Dostępne odpowiedzi</div>
            <div><strong>{{ $credits['contact'] ?? 0 }}</strong>Dostępne kontakty</div>
        </section>
    @endif
    <section class="panel finance-form">
        <div class="finance-heading">
            <div><h2>Historia zamówień</h2><p>Otwórz zamówienie, aby sprawdzić płatność, dokumenty lub zwroty.</p></div>
            @if($canPurchase ?? true)<x-ui.button :href="route('finance.shop')">Przejdź do sklepu</x-ui.button>@endif
        </div>
        <div class="finance-scroll"><table class="finance-table">
            <thead><tr><th>Zamówienie</th><th>Status</th><th>Data</th><th class="right">Brutto</th></tr></thead>
            <tbody>@forelse($orders as $sale)
                <tr><td><a class="text-link finance-code" href="{{ route('finance.order', $sale->public_id) }}">{{ $sale->number }}</a>
                    @if($sale->mode !== 'LIVE')<br><span class="meta">{{ $sale->mode }}</span>@endif</td>
                    <td>{{ \App\Modules\Finance\ShopController::STATES[$sale->status] }}</td>
                    <td>{{ \App\Modules\Messaging\MessageViews::time($sale->created_at) }}</td>
                    <td class="right">{{ \App\Modules\Finance\Finance::zl($sale->gross) }}</td></tr>
            @empty<tr><td colspan="4">Brak zamówień.</td></tr>@endforelse</tbody>
        </table></div>
        {{ $orders->links() }}
    </section>
    @if($hasProfile ?? false)
        <section class="panel finance-form finance-section"><h2>Zapisane dane rozliczeniowe</h2>
            <form method="post" action="{{ route('finance.buyer.forget') }}">@csrf @method('DELETE')
                <x-ui.button type="submit" secondary>Usuń dane do przyszłych zakupów</x-ui.button>
            </form>
        </section>
    @endif
</x-layouts.account>
