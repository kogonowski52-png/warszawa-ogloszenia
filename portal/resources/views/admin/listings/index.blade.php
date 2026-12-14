<x-layouts.admin title="Ogłoszenia">
    <section class="panel account-panel listing-admin-links">
        <h2 class="sr-only">Operacje ogłoszeń</h2>
        <x-ui.button :href="route('admin.listings.index',['status'=>'awaiting_moderation'])">Kolejka moderacji</x-ui.button>
        @can('listings.reports')<x-ui.button :href="route('admin.listings.reports')" secondary>Zgłoszenia nadużyć</x-ui.button>@endcan
        @can('listings.rules')<x-ui.button :href="route('admin.listings.policy')" secondary>Limity i polityka</x-ui.button>@endcan
        <x-ui.button :href="route('admin.listings.export',$filters)" secondary>Pobierz raport CSV</x-ui.button>
    </section>
    <dl class="stats listing-stat-metrics">
        @foreach(['published','awaiting_moderation','needs_changes','rejected','expired','paused'] as $status)
            <div><dt><a href="{{ route('admin.listings.index',['status'=>$status]) }}">{{ \App\Modules\Listings\Listing::STATUSES[$status] }}</a></dt><dd>{{ $counts[$status] ?? 0 }}</dd></div>
        @endforeach
    </dl>
    <section class="panel account-panel">
        <h2>{{ ($filters['status'] ?? '') === 'awaiting_moderation' ? 'Kolejka moderacji' : 'Lista ogłoszeń' }}</h2>
        <form class="admin-filters listing-admin-filters" action="{{ route('admin.listings.index') }}" method="get" aria-label="Filtry ogłoszeń">
            <x-ui.field name="q" label="Szukaj w ogłoszeniach" :value="$filters['q'] ?? ''" maxlength="80" placeholder="Tytuł lub identyfikator" />
            <div class="field"><label for="admin_listing_status">Status</label><select id="admin_listing_status" name="status"><option value="">Wszystkie</option>
                @foreach(\App\Modules\Listings\Listing::STATUSES as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_category">Kategoria</label><select id="admin_listing_category" name="category"><option value="">Wszystkie</option>
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected((int)($filters['category'] ?? 0)===$category->id)>{{ $category->name }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_kind">Rodzaj</label><select id="admin_listing_kind" name="kind"><option value="">Wszystkie</option>
                @foreach(config('listings.types') as $value=>$label)<option value="{{ $value }}" @selected(($filters['kind'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <div class="field"><label for="admin_listing_sort">Sortowanie</label><select id="admin_listing_sort" name="sort">
                @foreach(['new'=>'Najnowsze','old'=>'Najstarsze','expires'=>'Termin wygaśnięcia'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'new') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <details class="admin-editor-row">
                <summary>Więcej filtrów</summary>
                <div class="admin-editor-fields">
                    <label>Lokalizacja <select name="location"><option value="">Wszystkie</option>
                        @foreach(app(\App\Modules\Catalog\CatalogTree::class)->places()->take(500) as $place)<option value="{{ $place->id }}" @selected((int) ($filters['location'] ?? 0) === $place->id)>{{ $place->name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="owner" label="Identyfikator użytkownika" :value="$filters['owner'] ?? ''" maxlength="26" />
                    <x-ui.field name="company" label="Identyfikator firmy" :value="$filters['company'] ?? ''" maxlength="26" />
                    <x-ui.field name="since" label="Dodane od" type="date" :value="$filters['since'] ?? ''" />
                    <x-ui.field name="until" label="Dodane do" type="date" :value="$filters['until'] ?? ''" />
                    <x-ui.field name="min_price" label="Cena od (zł)" type="number" min="0" :value="$filters['min_price'] ?? ''" />
                    <x-ui.field name="max_price" label="Cena do (zł)" type="number" min="0" :value="$filters['max_price'] ?? ''" />
                    <x-ui.field name="reports" label="Minimalna liczba otwartych zgłoszeń" type="number" min="1" max="20" :value="$filters['reports'] ?? ''" />
                    <label><input type="checkbox" name="promoted" value="1" @checked($filters['promoted'] ?? false)> Z aktywnym promowaniem</label>
                </div>
            </details>
            <x-ui.button type="submit">Filtruj</x-ui.button>
        </form>
        @if($items->isEmpty())
            <x-ui.empty title="Brak pasujących ogłoszeń" description="Zmodyfikuj filtry lub wróć do wszystkich ogłoszeń." />
        @else
            @canany(['listings.review', 'listings.control'])
                <form id="admin-listing-bulk" class="listing-bulk" action="{{ route('admin.listings.bulk.preview') }}" method="post">
                    @csrf
                    @can('listings.review')
                    <label>Operacja <select name="action">@foreach(\App\Modules\Listings\ListingModerationController::BULK_ACTIONS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    @endcan
                    <x-ui.field name="reason" label="Uzasadnienie decyzji" required minlength="8" maxlength="500" />
                    @can('listings.review')<x-ui.button type="submit" secondary>Sprawdź zakres operacji</x-ui.button>@endcan
                    @can('listings.control')
                        <details class="admin-editor-row">
                            <summary>Przeniesienie do innej kategorii</summary>
                            <div class="admin-editor-fields">
                                <label>Kategoria docelowa <select name="destination">
                                    <option value="">Wybierz kategorię</option>
                                    @foreach($destinations as $category)
                                        <option value="{{ $category->id }}" @selected((int) old('destination') === $category->id)>{{ $category->name }} · {{ $category->slug }}</option>
                                    @endforeach
                                </select></label>
                                <x-ui.field name="additional" label="Dodatkowe identyfikatory ogłoszeń" type="textarea" maxlength="5600" rows="2"
                                    hint="Rozdziel identyfikatory z innych stron przecinkiem lub odstępem." />
                                <x-ui.field name="mapping" label="Mapowanie atrybutów" type="textarea" maxlength="1500" rows="2"
                                    hint="Podaj jeden klucz_docelowy=klucz_zrodlowy w wierszu. Zgodne identyczne klucze są dobierane automatycznie." />
                                <button type="submit" class="button button-secondary" formaction="{{ route('admin.listings.category.preview') }}">Podgląd przeniesienia</button>
                            </div>
                        </details>
                    @endcan
                </form>
            @endcanany
            <div class="table-scroll" tabindex="0" role="region" aria-label="Wyniki ogłoszeń">
                <table class="users-table">
                    <caption>Wyniki wyszukiwania</caption>
                    <thead><tr>@canany(['listings.review', 'listings.control'])<th scope="col">Wybór</th>@endcanany<th scope="col">Ogłoszenie</th><th scope="col">Właściciel</th><th scope="col">Status</th><th scope="col">Cena lub warunki</th></tr></thead>
                    <tbody>
                        @foreach($items as $item)
                            @php($listingData=$item->working())
                            <tr>
                                @canany(['listings.review', 'listings.control'])
                                    <td><input type="checkbox" form="admin-listing-bulk" name="listing_ids[]" value="{{ $item->public_id }}" aria-label="Zaznacz {{ $listingData['title'] ?? 'szkic' }}" @disabled($item->status === 'deleted' || $item->owner_id === auth()->id())></td>
                                @endcanany
                                <th scope="row"><a class="text-link" href="{{ route('admin.listings.show',$item->public_id) }}">{{ $listingData['title'] ?? 'Nowe ogłoszenie' }}</a><small>{{ $item->category?->name }}</small></th>
                                <td>{{ $item->owner?->name }}</td><td><span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$item->status] }}</span></td>
                                <td>{{ \App\Modules\Listings\ListingPrice::label($listingData['price_mode'] ?? 'fixed', $listingData['price_grosze'] ?? null, $listingData['price_to_grosze'] ?? null) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $items->links('components.ui.pagination') }}
        @endif
    </section>
</x-layouts.admin>
