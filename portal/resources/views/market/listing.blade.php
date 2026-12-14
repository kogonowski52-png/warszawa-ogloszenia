@php
    $adContext = ['category' => (int)$listing->category_id, 'location' => (int)$listing->location_id];
@endphp
<x-layouts.public :title="$listing->title" :canonical="$listing->url()" :description="$meta" :image="$listing->coverUrl()" :noindex="$listing->visibility === 'unlisted'">
    <div class="wrap page listing-detail-page">
        <nav class="crumbs" aria-label="Ścieżka nawigacji">
            <a href="{{ rtrim(route('home'), '/') }}/">Strona główna</a><span aria-hidden="true">/</span>
            <a href="{{ route('search', ['kategoria'=>$listing->category->slug]) }}">{{ $listing->category->name }}</a>
            <span aria-hidden="true">/</span><span aria-current="page">Szczegóły ogłoszenia</span>
        </nav>
        <x-ui.form-feedback />
        <div class="listing-detail-heading">
            <p class="meta">{{ config('listings.types.'.$listing->kind) }} · {{ $listing->location?->name }}</p>
            <h1>{{ $listing->title }}</h1>
            @if($listing->status === 'reserved')<span class="status-tag">Zarezerwowane</span>@endif
        </div>
        <div class="listing-detail-layout">
            <div class="listing-main">
                @php
                    $ordered = $listing->images->sortBy(fn($image) => $image->id === $listing->cover_image_id ? -1 : $image->position);
                @endphp
                @if($ordered->isNotEmpty())
                    <section class="panel listing-visuals" aria-label="Zdjęcia ogłoszenia" data-listing-gallery>
                        <div class="listing-photos">
                            @foreach($ordered as $image)
                                <button type="button" class="photo-button" data-gallery-photo="{{ $image->url($listing,1440) }}" aria-label="Powiększ zdjęcie {{ $loop->iteration }}">
                                    <img src="{{ $image->url($listing,$loop->first ? 760 : 360) }}"
                                        srcset="{{ $image->srcset($listing) }}" sizes="{{ $loop->first ? '(max-width: 700px) 94vw, (max-width: 1500px) 65vw, 1000px' : '170px' }}"
                                        width="{{ $image->width }}" height="{{ $image->height }}" alt="" @unless($loop->first)loading="lazy"@endunless decoding="async">
                                </button>
                            @endforeach
                        </div>
                        <dialog class="listing-lightbox" data-gallery-dialog aria-label="Powiększone zdjęcie">
                            <button type="button" class="btn secondary gallery-close" data-gallery-close>Zamknij podgląd</button>
                            <img alt="Powiększone zdjęcie ogłoszenia" data-gallery-full>
                            <div class="wizard-actions"><x-ui.button secondary data-gallery-previous>Poprzednie zdjęcie</x-ui.button><x-ui.button secondary data-gallery-next>Następne zdjęcie</x-ui.button></div>
                        </dialog>
                    </section>
                @elseif($listing->coverUrl())
                    <img class="detail-cover" src="{{ $listing->coverUrl() }}" alt="" width="740" height="450" decoding="async">
                @endif
                <section class="panel account-panel">
                    @if(count($listing->parameters ?? []))
                        <h2>Najważniejsze parametry</h2>
                        <x-listing.parameters :definitions="$definitions" :parameters="$listing->parameters ?? []" />
                    @endif
                    @if($listing->product_condition)<p class="meta">Stan · {{ config('listings.conditions.'.$listing->product_condition) }}</p>@endif
                    <h2>Opis ogłoszenia</h2><p class="description">{{ $listing->description }}</p>
                </section>
                @if($listing->visibility === 'public')<x-ui.ad-slot placement="listing-detail" :context="$adContext" />@endif
            </div>
            <aside class="listing-details-side">
                <section class="panel account-panel listing-contact">
                    <p class="meta">{{ config('listings.price_modes.'.$listing->price_mode) }}</p>
                    <p class="price">{{ $listing->priceLabel() }}</p>
                    <a class="text-link" href="{{ route('search',['lokalizacja'=>$listing->location?->slug]) }}"><x-ui.icon name="pin" :size="17" /> {{ $listing->location?->name }}</a>
                    @if($listing->postal_code)<p class="meta">Kod pocztowy · {{ $listing->postal_code }}</p>@endif
                    @if($listing->guest_owner_id && \App\Modules\GuestPublications\GuestSettings::get()['contact'])
                        <x-ui.button :href="route('guest.contact.form',$listing->public_id)"><x-ui.icon name="chat" /> Napisz wiadomość</x-ui.button>
                    @elseif($listing->owner_id && auth()->id() !== $listing->owner_id)
                        <x-ui.button :href="route('messages.compose',$listing->public_id)"><x-ui.icon name="chat" /> Napisz wiadomość</x-ui.button>
                    @endif
                    @if($listing->phone_cipher)
                        <form method="post" action="{{ route('listing.contact', $listing->public_id) }}">
                            @csrf <x-ui.button type="submit">Pokaż numer telefonu</x-ui.button>
                        </form>
                        @guest<p class="meta">Kontakt telefoniczny po zalogowaniu.</p>@endguest
                    @endif
                    <div class="wizard-actions">
                        <form method="post" action="{{ route($favorite ? 'favorites.remove' : 'favorites.add',$listing->public_id) }}">
                            @csrf @if($favorite)@method('DELETE')@endif
                            <x-ui.button type="submit" secondary>{{ $favorite ? 'Usuń z ulubionych' : 'Dodaj do ulubionych' }}</x-ui.button>
                        </form>
                        <x-ui.button secondary data-listing-share="{{ $listing->url() }}" data-listing-engagement="{{ route('listing.engagement',[$listing->public_id,'shares']) }}" data-token="{{ csrf_token() }}">Udostępnij</x-ui.button>
                    </div>
                    <p role="status" data-share-status></p>
                </section>
                <section class="panel account-panel">
                    <h2>Ogłoszeniodawca</h2>
                    <p>{{ $listing->company?->name ?? $listing->owner?->name ?? $listing->guest_contact_name }}</p>
                    @if($listing->company)<p class="meta">Konto firmowe</p>@endif
                    @if($listing->owner?->email_verified_at && $listing->owner->profile?->is_public)
                        <a class="text-link" href="{{ route('profile.public',$listing->owner->public_id) }}">Profil ogłoszeniodawcy</a>
                    @endif
                    <p class="meta">Dodano {{ $listing->published_at->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM YYYY') }}</p>
                    <p class="meta listing-identifier">Identyfikator ogłoszenia · {{ $listing->public_id }}</p>
                </section>
                <section class="panel account-panel">
                    <h2>Bezpieczna transakcja</h2>
                    <p class="meta">Sprawdź przedmiot i dane sprzedającego przed zapłatą. Ustal sposób odbioru i korzystaj ze sprawdzonych metod płatności.</p>
                    <a class="text-link" href="{{ route('reports.form',$listing->public_id) }}">Zgłoś nadużycie</a>
                </section>
                @if($listing->visibility === 'public')<x-ui.ad-slot placement="listing-detail-side" :context="$adContext" />@endif
            </aside>
        </div>
        @if($listing->visibility === 'public')<x-ui.ad-slot placement="listing-detail-bottom" :context="$adContext" />@endif
        @foreach(['Podobne ogłoszenia' => $related, 'Inne ogłoszenia sprzedającego' => $more] as $title => $items)
            @if($items->isNotEmpty())
                <section class="section"><h2>{{ $title }}</h2><div class="listing-grid">@foreach($items as $item)<x-market.card :listing="$item" />@endforeach</div></section>
            @endif
        @endforeach
    </div>
    @if($listing->visibility === 'public' && config('portal.seo.index'))
        <script type="application/ld+json">{!! json_encode($structured, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
    @endif
</x-layouts.public>
