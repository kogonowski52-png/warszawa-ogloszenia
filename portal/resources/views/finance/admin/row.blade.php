@php($money = \App\Modules\Finance\Finance::class)
@switch($section)
    @case('zamowienia')
        <div class="finance-heading"><a class="text-link finance-code" href="{{ route('admin.finance.order',$row->public_id) }}">{{ $row->number }}</a><strong>{{ $money::zl($row->gross) }}</strong></div>
        <p class="meta">{{ \App\Modules\Finance\ShopController::STATES[$row->status] }} · {{ $row->created_at }}</p>
        @break
    @case('platnosci')
        <div class="finance-heading"><strong class="finance-code">{{ $row->reference }}</strong><strong>{{ $money::zl($row->gross) }}</strong></div>
        <p class="meta">{{ $row->provider }} · {{ $row->state }} · {{ $row->remote_id ?? 'Brak identyfikatora operatora' }}</p>
        @can('finance.reconcile')
        @if($row->state !== 'captured')
            <form method="post" action="{{ route('admin.finance.mutate','verify') }}">@csrf <input type="hidden" name="id" value="{{ $row->id }}"><x-ui.button type="submit" secondary>Sprawdź u operatora</x-ui.button></form>
        @endif
        @endcan
        @break
    @case('dokumenty')
        <div class="finance-heading"><strong>{{ \App\Modules\Finance\Documents::LABELS[$row->kind] }} · {{ $row->number }}</strong><strong>{{ $money::zl($row->gross) }}</strong></div>
        <p class="meta">{{ $row->issued_on }} @if($row->ksef_state) · KSeF {{ $row->ksef_state }}@endif</p>
        <div class="finance-actions">
            <a class="text-link" href="{{ route('admin.finance.document', [$row->public_id,'pdf']) }}">PDF</a>
            @if(in_array($row->kind, ['invoice','correction'], true))<a class="text-link" href="{{ route('admin.finance.document', [$row->public_id,'xml']) }}">XML</a>@endif
            @if($row->ksef_state === 'accepted')<a class="text-link" href="{{ route('admin.finance.document', [$row->public_id,'upo']) }}">UPO</a>@endif
        </div>
        @break
    @case('zwroty')
        <div class="finance-heading"><strong class="finance-code">{{ $row->public_id }}</strong><strong>{{ $money::zl($row->gross) }}</strong></div>
        <p class="meta">{{ $row->state }} · {{ $row->created_at }} @if($row->two_person) · Wymaga drugiej osoby @endif</p>
        <p>{{ $money::unseal($row->reason_cipher)['reason'] }}</p>
        @if($row->state === 'requested')
            <form class="finance-actions" method="post" action="{{ route('admin.finance.mutate','refund') }}">@csrf
                <input type="hidden" name="id" value="{{ $row->id }}">
                <x-ui.button type="submit" name="approve" value="1">Zatwierdź zwrot</x-ui.button>
                <x-ui.button type="submit" name="approve" value="0" secondary>Odrzuć wniosek</x-ui.button>
            </form>
        @endif
        @break
    @case('reklamacje')
        <strong>{{ ['withdrawal'=>'Odstąpienie','complaint'=>'Reklamacja','chargeback'=>'Spór operatora'][$row->kind] }} · {{ $row->state }}</strong>
        @can('finance.orders')<a class="text-link" href="{{ route('admin.finance.order', $row->order_public) }}">Zamówienie</a>@endcan
        @foreach($messages[$row->id] ?? [] as $message)<p>{{ $money::unseal($message->body_cipher)['text'] }}</p>@endforeach
        @if(in_array($row->state, ['open','review'], true))
            <details class="finance-details"><summary>Rozpatrz sprawę</summary>
                <form class="account-form" method="post" action="{{ route('admin.finance.mutate','claim') }}">@csrf
                    <input type="hidden" name="id" value="{{ $row->id }}">
                    <label>Decyzja <select name="state"><option value="review">W toku</option><option value="resolved">Rozstrzygnięta</option><option value="rejected">Odrzucona</option></select></label>
                    <label>Uzasadnienie dla klienta <textarea name="decision" required maxlength="1800"></textarea></label>
                    <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
                </form>
            </details>
        @endif
        @break
    @case('produkty')
        <div class="finance-heading"><strong>{{ $row->name }}</strong><span class="meta">{{ $row->sku }} · wersja {{ $row->version }} · {{ ['draft'=>'Szkic','active'=>'Aktywny','inactive'=>'Wyłączony'][$row->state] }}</span></div>
        <p class="meta">{{ $row->description }}</p>
        <details class="finance-details"><summary>Edytuj produkt</summary>
            <form method="post" class="account-form" action="{{ route('admin.finance.mutate','product') }}">@csrf
                <input type="hidden" name="id" value="{{ $row->id }}"><input type="hidden" name="version" value="{{ $row->version }}">
                <x-ui.field name="name" label="Nazwa" :value="$row->name" maxlength="120" required />
                <label>Opis <textarea name="description" maxlength="500" required>{{ $row->description }}</textarea></label>
                <div class="finance-fields">
                    <label>Status <select name="state">
                        @foreach(['draft'=>'Szkic','active'=>'Aktywny','inactive'=>'Wyłączony'] as $code=>$label)
                            @if($code !== 'active' || in_array($row->kind, \App\Modules\Finance\Finance::DELIVERY, true))<option value="{{ $code }}" @selected($row->state === $code)>{{ $label }}</option>@endif
                        @endforeach
                    </select></label>
                    <x-ui.field name="period_days" type="number" label="Ważność w dniach" :value="$row->period_days" min="1" max="730" />
                </div>
                @if(in_array($row->kind, \App\Modules\Finance\Finance::DELIVERY, true))
                    <label>Definicja uprawnień JSON<textarea name="definition" maxlength="4000" rows="3">{{ $row->delivery }}</textarea></label>
                @endif
                <x-ui.button type="submit">Zapisz nową wersję produktu</x-ui.button>
            </form>
        </details>
        @break
    @case('ceny')
        <div class="finance-heading"><strong>{{ $row->sku }}</strong><strong>{{ $money::zl($row->gross) }}</strong></div>
        <p class="meta">VAT {{ $row->code }} · od {{ $row->starts_at }} UTC @if($row->ends_at) do {{ $row->ends_at }} UTC @endif</p>
        @break
    @case('kupony')
        <div class="finance-heading"><strong>{{ $row->code }}</strong><span>{{ $row->active ? 'Aktywny' : 'Wyłączony' }}</span></div>
        <p class="meta">{{ ['percent'=>'Rabat procentowy','fixed'=>'Rabat kwotowy','free'=>'Bezpłatna funkcja'][$row->kind] }}
            · {{ $row->max_uses }} użyć · do {{ $row->ends_at }} UTC</p>
        @if($row->active)
            <form method="post" action="{{ route('admin.finance.mutate','coupon') }}">@csrf <input type="hidden" name="id" value="{{ $row->id }}"><x-ui.button type="submit" name="disable" value="1" secondary>Wyłącz kupon</x-ui.button></form>
        @endif
        @break
    @case('podatki')
        @php($seller = $money::unseal($row->profile_cipher))
        <strong>{{ $seller['name'] }} · {{ $seller['environment'] }}</strong>
        <p class="meta">{{ $row->effective_at }} UTC · {{ $row->approved_at ? 'Zatwierdzona' : 'Oczekuje na zatwierdzenie' }} · VAT {{ $seller['vat'] }} · KSeF {{ $seller['ksef'] }}</p>
        @if(!$row->approved_at && $row->created_by !== auth()->id())
            <form class="finance-actions" method="post" action="{{ route('admin.finance.mutate','seller-approve') }}">@csrf
                <input type="hidden" name="id" value="{{ $row->id }}"><label><input type="checkbox" name="confirm" value="1" required> Zweryfikowałem dane i podstawy rozliczeń</label>
                @if(in_array($row->kind, \App\Modules\Finance\Finance::DELIVERY, true))
                    <label>Definicja uprawnień JSON<textarea name="definition" maxlength="4000" rows="3">{{ $row->delivery }}</textarea></label>
                @endif
                <x-ui.button type="submit">Zatwierdź wersję</x-ui.button>
            </form>
        @endif
        @break
    @case('ksef')
        <strong>{{ $row->number }} · {{ $row->state }}</strong>
        <p class="meta">{{ $row->environment }} @if($row->ksef_number) · {{ $row->ksef_number }}@endif @if($row->last_code) · Kod {{ $row->last_code }}@endif</p>
        @if(!in_array($row->state, ['accepted','rejected','review'], true))
            <form method="post" action="{{ route('admin.finance.mutate','ksef') }}">@csrf
                <input type="hidden" name="id" value="{{ $row->document_id }}"><x-ui.button type="submit" secondary>Wznów sprawdzanie</x-ui.button>
            </form>
        @endif
        @break
    @case('uzgadnianie')
        <strong>{{ $row->kind }} · {{ $row->state === 'open' ? 'Otwarta' : 'Wyjaśniona' }}</strong>
        @if($row->order_public)@can('finance.orders') <a class="text-link" href="{{ route('admin.finance.order',$row->order_public) }}">Zamówienie</a>@endcan @endif
        <p class="meta">{{ $row->created_at }}</p>
        @if($row->state === 'open')
            <details class="finance-details"><summary>Zapisz wyjaśnienie</summary><form method="post" class="account-form" action="{{ route('admin.finance.mutate','issue') }}">@csrf
                <input type="hidden" name="id" value="{{ $row->id }}"><label>Uzasadnienie <textarea name="decision" maxlength="900" required></textarea></label>
                <x-ui.button type="submit">Oznacz jako wyjaśnioną</x-ui.button>
            </form></details>
        @endif
        @break
    @case('audyt')
        <strong>{{ $row->event }}</strong> · {{ $row->created_at }} · {{ $row->actor_id ? 'Konto '.$row->actor_id : 'System' }}
        @if($row->order_public)@can('finance.orders') · <a class="text-link" href="{{ route('admin.finance.order',$row->order_public) }}">Zamówienie</a>@endcan @endif
        @break
@endswitch
