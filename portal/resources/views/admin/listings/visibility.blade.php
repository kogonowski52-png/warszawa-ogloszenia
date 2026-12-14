<section class="panel account-panel listing-visibility">
    <h2>Widoczność i okres publikacji</h2>
    <dl class="listing-visibility-data">
        <div><dt>Widoczność</dt><dd>{{ $control['state'] ? \App\Modules\Listings\PaidListingControl::STATES[$control['state']->state] : \App\Modules\Listings\Listing::STATUSES[$listing->status] }}</dd></div>
        <div><dt>Moderacja</dt><dd>{{ ['approved' => 'Zatwierdzona', 'automatic' => 'Automatyczna', 'pending' => 'Oczekuje', 'changes' => 'Do poprawy', 'rejected' => 'Odrzucona', 'unreviewed' => 'Bez decyzji'][$listing->moderation_status] }}</dd></div>
        <div><dt>Świadczenie</dt><dd>{{ $control['cycle']?->grant_id ? 'Opłacona publikacja' : ($control['cycle']?->credit_use_id ? 'Pakiet publikacji' : 'Brak aktywnego płatnego cyklu') }}</dd></div>
    </dl>
    @if($listing->expires_at)<p>Ważność do {{ $listing->expires_at->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</p>@endif
    @if($control['promotions']->isNotEmpty())
        <h3>Ostatnie promocje</h3>
        <ul class="admin-rows">
            @foreach($control['promotions'] as $promo)
                <li>{{ \App\Modules\Monetization\Promotions::LABELS[$promo->variant] ?? $promo->variant }}
                    · {{ \App\Modules\Monetization\Promotions::STATES[$promo->state] }}
                    @if($promo->ends_at) · do {{ \Illuminate\Support\Carbon::parse($promo->ends_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}@endif
                    @if($control['state'] && in_array($promo->state, ['running', 'scheduled'], true)) · emisja wstrzymana @endif
                </li>
            @endforeach
        </ul>
    @endif
    @can('finance.reconcile')
        <p><a class="text-link" href="{{ route('admin.finance.section', ['section' => 'reklamacje']) }}">Otwórz reklamacje i weryfikację finansową</a></p>
    @endcan
    @if($listing->owner_id !== auth()->id())
        <form class="account-form" method="post" action="{{ route('admin.listings.visibility', $listing->public_id) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $control['version'] }}">
            <label>Działanie administracyjne <select name="action">
                @foreach(\App\Modules\Listings\PaidListingControl::ACTIONS as $value => $label)
                    @if(!in_array($value, ['resume', 'release'], true) || $control['state'])
                        <option value="{{ $value }}" @selected(old('action') === $value)>{{ $label }}</option>
                    @endif
                @endforeach
            </select></label>
            <label>Nowa lokalizacja <select name="destination_location"><option value="">Dotyczy zmiany lokalizacji</option>
                @foreach(app(\App\Modules\Catalog\CatalogTree::class)->places()->take(500) as $place)
                    <option value="{{ $place->id }}">{{ $place->name }}</option>
                @endforeach
            </select></label>
            <x-ui.field name="reason" id="visibility-reason" label="Uzasadnienie" type="textarea" required minlength="8" maxlength="500" rows="3" />
            <label><input type="checkbox" name="confirm" value="1" required> Potwierdzam decyzję administracyjną</label>
            <x-ui.button type="submit">Zapisz widoczność</x-ui.button>
        </form>
    @endif
</section>
