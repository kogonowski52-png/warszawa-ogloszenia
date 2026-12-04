<x-layouts.account title="Moje ogłoszenia">
    <div class="section-head">
        <p class="meta">Zarządzaj szkicami, publikacją i wynikami ofert.</p>
        <x-ui.button :href="route('listings.start')">Dodaj ogłoszenie</x-ui.button>
    </div>
    <nav class="listing-tabs" aria-label="Status ogłoszeń">
        @foreach(\App\Modules\Listings\OwnerListingsController::TABS as $key => $label)
            <a href="{{ route('listings.mine', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <section class="panel account-panel">
        <form class="listing-filters" method="get" action="{{ route('listings.mine') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-ui.field name="q" label="Szukaj w moich ogłoszeniach" :value="$filters['q'] ?? ''" maxlength="80" />
            <div class="field"><label for="mine_sort">Sortowanie</label><select name="sort" id="mine_sort">
                @foreach(['new' => 'Najnowsze', 'old' => 'Najstarsze', 'price' => 'Cena rosnąco'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'new') === $value)>{{ $label }}</option>
                @endforeach
            </select></div>
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        @can('listings.transfer')<a class="text-link" href="{{ route('listings.transfer') }}">Import i eksport</a>@endcan
    </section>
    @if($items->isEmpty())
        <x-ui.empty title="Brak ogłoszeń" description="Dodaj pierwszą ofertę albo zmień kryteria wyszukiwania." />
    @else
        <form id="owner-bulk" class="panel listing-bulk" method="post" action="{{ route('listings.bulk') }}">
            @csrf
            <div class="field"><label for="bulk_action">Działanie na zaznaczonych</label><select id="bulk_action" name="action">
                <option value="pause">Wstrzymaj</option><option value="complete">Zakończ</option><option value="archive">Archiwizuj</option>
            </select></div>
            <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam.</label>
            <x-ui.button type="submit" secondary>Wykonaj</x-ui.button>
        </form>
        <div class="owner-list">
        @foreach($items as $item)
            @php
                $data = $item->working();
                $title = $data['title'] ?? 'Nowe ogłoszenie';
                $metrics = $totals[$item->id] ?? null;
            @endphp
            <article class="panel owner-listing">
                <label class="item-select"><input type="checkbox" name="listing_ids[]" form="owner-bulk" value="{{ $item->public_id }}"><span class="sr-only">Zaznacz {{ $title }}</span></label>
                @if($item->coverImage)<img src="{{ $item->coverImage->url($item, public:false) }}" width="120" height="90" alt="" loading="lazy">@endif
                <div class="owner-listing-body">
                    <div class="section-head"><h2>{{ $title }}</h2><span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$item->status] }}</span></div>
                    <p class="price">{{ \App\Modules\Listings\ListingPrice::label($data['price_mode'] ?? 'fixed', $data['price_grosze'] ?? null, $data['price_to_grosze'] ?? null) }}</p>
                    <dl class="owner-metrics">
                        <div><dt>Wyświetlenia</dt><dd>{{ $metrics->views ?? 0 }}</dd></div><div><dt>Zapisane przez</dt><dd>{{ $favorites[$item->id] ?? 0 }}</dd></div>
                        <div><dt>Kontakt</dt><dd>{{ ($metrics->reveals ?? 0) + ($metrics->calls ?? 0) }}</dd></div>
                    </dl>
                    @if($item->published_at || $item->expires_at)
                        <p class="meta">Publikacja {{ $item->published_at?->timezone('Europe/Warsaw')->format('d.m.Y') ?? '—' }} · Wygaśnięcie {{ $item->expires_at?->timezone('Europe/Warsaw')->format('d.m.Y') ?? '—' }}</p>
                    @endif
                    @if($item->decision_reason)<p class="meta">{{ $item->decision_reason }}</p>@endif
                    @php
                        $eligibleCredits = static fn ($kind) => $credits->get($kind, collect())
                            ->contains(fn ($credit) => $credit->company_id === null || (int)$credit->company_id === (int)$item->company_site_id);
                        $canPromote = $item->status === 'published' && $item->visibility === 'public' && !$item->expires_at?->isPast();
                    @endphp
                    @if($canPromote || (in_array($item->status, \App\Modules\Listings\Listing::EDITABLE, true) && $eligibleCredits('photos')))
                        <div class="finance-actions">
                            @if($canPromote)
                                @foreach(['listing-bump-1d'=>'Podbij','listing-highlight-7d'=>'Wyróżnij'] as $sku=>$label)
                                    @if(in_array($sku,$promoSkus,true))
                                        <a class="text-link" href="{{ route('monetization.prices',['sekcja'=>'promowanie','produkt'=>$sku,'cel'=>$item->public_id]) }}">{{ $label }}</a>
                                    @endif
                                @endforeach
                                @if($eligibleCredits('listing_promo'))
                                    <form method="post" action="{{ route('monetization.credit.listing',$item->public_id) }}">@csrf
                                        <input type="hidden" name="kind" value="listing_promo"><x-ui.button type="submit" secondary>Użyj promocji z pakietu</x-ui.button>
                                    </form>
                                @endif
                            @endif
                            @if(in_array($item->status, \App\Modules\Listings\Listing::EDITABLE, true) && $eligibleCredits('photos'))
                                <form method="post" action="{{ route('monetization.credit.listing',$item->public_id) }}">@csrf
                                    <input type="hidden" name="kind" value="photos"><x-ui.button type="submit" secondary>Zwiększ limit zdjęć</x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                    @if($item->status === 'awaiting_payment')
                        <p class="meta">{{ \App\Modules\Listings\PublicationRules::label('payment') }}</p>
                        @if(\App\Modules\Finance\Finance::mode() !== 'DISABLED')<a class="text-link" href="{{ route('monetization.prices', ['sekcja'=>'publikacja','produkt'=>$item->publication_intent,'cel'=>$item->public_id]) }}">Kup uprawnienie do publikacji</a>@endif
                    @endif
                    <div class="owner-actions">
                        @if(in_array($item->status, \App\Modules\Listings\Listing::EDITABLE, true))
                            <x-ui.button :href="route('listings.wizard', [$item->public_id, min(9,max(1,$item->draft_data === null ? 1 : $item->progress))])" secondary>{{ $item->status === 'draft' ? 'Wznów szkic' : 'Edytuj' }}</x-ui.button>
                        @endif
                        @if(in_array($item->status, \App\Modules\Listings\Listing::ACTIVE, true))<x-ui.button :href="$item->url()" secondary>Zobacz ofertę</x-ui.button>@endif
                        <x-ui.button :href="route('listings.statistics', $item->public_id)" secondary>Statystyki</x-ui.button>
                        <form method="post" action="{{ route('listings.copy', $item->public_id) }}">
                            @csrf <input type="hidden" name="key" value="{{ \App\Modules\Listings\OwnerListingsController::copyKey() }}">
                            <x-ui.button type="submit" secondary>Kopiuj dane</x-ui.button>
                        </form>
                        @foreach(\App\Modules\Listings\ListingLifecycle::actions($item) as $action)
                            <form method="post" action="{{ route('listings.action',$item->public_id) }}">
                                @csrf <input type="hidden" name="action" value="{{ $action }}">
                                <x-ui.button type="submit" :secondary="$action !== 'publish'">{{ \App\Modules\Listings\ListingLifecycle::OWNER_ACTIONS[$action] }}</x-ui.button>
                            </form>
                        @endforeach
                    </div>
                </div>
            </article>
        @endforeach
        </div>
        {{ $items->links('components.ui.pagination') }}
    @endif
</x-layouts.account>
