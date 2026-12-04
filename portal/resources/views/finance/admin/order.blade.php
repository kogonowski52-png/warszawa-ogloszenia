<x-layouts.admin title="Szczegóły finansowe zamówienia">
    @include('finance.admin.nav')
    <section class="panel finance-form finance-section">
        <div class="finance-heading"><h2 class="finance-code">{{ $sale->number }}</h2><span class="finance-mode">{{ $sale->mode }}</span></div>
        <p>{{ \App\Modules\Finance\ShopController::STATES[$sale->status] }} · {{ \App\Modules\Finance\Finance::zl($sale->gross) }}</p>
        @if($payment)<p>Płatność {{ $payment->provider }} · {{ $payment->state }} @if($payment->remote_id) · {{ $payment->remote_id }}@endif</p>@endif
        <ul class="finance-list">@foreach($items as $item)<li>{{ $item->name }} × {{ $item->quantity }} · {{ \App\Modules\Finance\Finance::zl($item->gross) }}</li>@endforeach</ul>
        <div class="finance-actions">
            @can('finance.reconcile')
                @if($payment && $payment->state !== 'captured')
                    <form method="post" action="{{ route('admin.finance.mutate', 'verify') }}">@csrf <input type="hidden" name="id" value="{{ $payment->id }}"><x-ui.button type="submit" secondary>Sprawdź u operatora</x-ui.button></form>
                @endif
                @if($sale->status === 'paid' && $sale->delivery_status === 'queued')
                    <form method="post" action="{{ route('admin.finance.mutate', 'fulfil') }}">@csrf <input type="hidden" name="id" value="{{ $sale->id }}"><x-ui.button type="submit" secondary>Ponów realizację</x-ui.button></form>
                @endif
            @endcan
            @can('finance.corrections')
                <form method="post" action="{{ route('admin.finance.mutate', 'documents') }}">@csrf <input type="hidden" name="id" value="{{ $sale->id }}"><x-ui.button type="submit" secondary>Sprawdź kompletność dokumentów</x-ui.button></form>
                @if($sale->status === 'refunded' && $sale->delivery_status === 'done')
                    <form method="post" action="{{ route('admin.finance.mutate', 'entitlements') }}">@csrf <input type="hidden" name="id" value="{{ $sale->id }}"><x-ui.button type="submit" secondary>Wycofaj pozostałe uprawnienia</x-ui.button></form>
                @endif
            @endcan
        </div>
    </section>
    @can('finance.refund_request')
        @if($sale->captured_payment_id && $sale->gross > $sale->refunded + $sale->reserved_refund)
            <section class="panel finance-form finance-section"><h2>Wniosek o zwrot</h2>
                <form method="post" action="{{ route('admin.finance.mutate', 'refund-request') }}" class="account-form">@csrf
                    <input type="hidden" name="id" value="{{ $sale->id }}"><input type="hidden" name="key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <x-ui.field name="gross" type="number" label="Kwota w groszach" min="1" :max="$sale->gross - $sale->refunded - $sale->reserved_refund" required />
                    <label>Powód <textarea name="reason" maxlength="900" required></textarea></label>
                    <x-ui.button type="submit">Zapisz wniosek</x-ui.button>
                </form>
            </section>
        @endif
    @endcan
    @can('finance.reconcile')
        <section class="panel finance-form finance-section"><h2>Historia operacji</h2><ul class="finance-list">
            @foreach($goods as $event)<li>{{ $event->created_at }} · {{ $event->event }} · {{ $event->actor_id ?? 'system' }}</li>@endforeach
        </ul></section>
    @endcan
</x-layouts.admin>
