@php
    $guestPublication = $guestPublication ?? false;
    $routePrefix = $guestPublication ? 'guest.listing.' : 'listings.';
    $steps = \App\Modules\Listings\ListingInput::STEPS;
    $form = $listing ? route($routePrefix.'save', [$listing->public_id, min($step, 8)]) : route($routePrefix.'create');
@endphp
<x-layouts.account title="Dodaj ogłoszenie" :focus-mode="true">
    @if($guestPublication)
        <div class="page-note wizard-actions"><strong>Dodajesz ogłoszenie bez zakładania konta</strong>
            <a class="text-link" href="{{ route('guest.index') }}">Moje ogłoszenia bez konta</a>
        </div>
    @endif
    <section class="panel wizard-panel">
        <header class="wizard-head">
            <div><p class="meta">Krok {{ $step }} z {{ count($steps) }}</p><h2>{{ $steps[$step] }}</h2></div>
            @if($listing)<span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$listing->status] }}</span>@endif
        </header>
        <progress class="wizard-progress" value="{{ $step }}" max="9" aria-label="Postęp kreatora">{{ $step }} z 9</progress>
        <nav class="wizard-nav" aria-label="Kroki kreatora">
            <ol>
                @foreach($steps as $number => $label)
                    <li @if($number === $step) aria-current="step" @endif>
                        @if($listing && $number <= $progress && $number !== $step)
                            <a href="{{ route($routePrefix.'wizard', [$listing->public_id, $number]) }}"><span>{{ $number }}</span>{{ $label }}</a>
                        @else
                            <span class="wizard-step"><span>{{ $number }}</span>{{ $label }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        @if($step === 4)
            @include('listing.wizard-media')
        @endif

        @if($step < 9)
        <form class="account-form wizard-form" action="{{ $form }}" method="post" @if($listing) data-listing-draft @endif @if(in_array($step, [1,2,3,5,6], true) && $listing) data-autosave @endif>
            @csrf
            @if($listing)
                @method('PATCH')
                <input type="hidden" name="version" value="{{ $listing->edit_version }}">
            @else
                <input type="hidden" name="key" value="{{ $key }}">
            @endif
            @switch($step)
                @case(1)
                    <p class="meta">Kategoria dobierze pola, dopuszczalne rodzaje ogłoszeń i warunki publikacji.</p>
                    <div class="field"><label for="category_id">Kategoria lub podkategoria</label>
                        <select id="category_id" name="category_id" data-listing-category required>
                            <option value="">Wybierz kategorię</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" data-types="{{ implode(',', $allowedTypes[$category->id] ?? []) }}" @selected((int) old('category_id', $data['category_id'] ?? 0) === $category->id)>{{ $category->parent ? $category->parent->name.' / ' : '' }}{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label for="kind">Rodzaj ogłoszenia</label><select id="kind" name="kind" data-listing-kind required>
                        <option value="">Wybierz rodzaj</option>
                        @foreach(config('listings.types') as $value => $label)<option value="{{ $value }}" @selected(old('kind', $data['kind'] ?? '') === $value)>{{ $label }}</option>@endforeach
                    </select></div>
                    @break
                @case(2)
                    <x-ui.field name="title" label="Tytuł" :value="$data['title'] ?? ''" required minlength="8" maxlength="160" hint="Wpisz nazwę i najważniejszą cechę oferty." data-listing-title />
                    <x-ui.field name="description" label="Opis" :value="$data['description'] ?? ''" type="textarea" required minlength="40" maxlength="10000" rows="7" data-listing-description />
                    <p class="meta" data-listing-count aria-live="polite"></p>
                    @if($policy['condition'])
                        <div class="field"><label for="product_condition">Stan produktu (opcjonalnie)</label><select name="product_condition" id="product_condition">
                            <option value="">Wybierz stan</option>
                            @foreach(config('listings.conditions') as $value => $label)<option value="{{ $value }}" @selected(old('product_condition',$data['product_condition'] ?? '') === $value)>{{ $label }}</option>@endforeach
                        </select></div>
                    @endif
                    <aside class="wizard-preview" aria-label="Podgląd na żywo">
                        <p class="meta">Podgląd na żywo</p><h3 data-preview-title>Twój tytuł</h3><p class="description" data-preview-description>Opis pojawi się podczas pisania.</p>
                    </aside>
                    @break
                @case(3)
                    @forelse($definitions as $key => $field)
                        @include('listing.wizard-parameter', ['value' => old('parameters.'.$key, $data['parameters'][$key] ?? $field['default'])])
                    @empty
                        <p class="meta">W tej kategorii nie ma dodatkowych parametrów.</p>
                    @endforelse
                    @break
                @case(4)
                    <p class="meta">Wybierz główne zdjęcie. Możesz wrócić i zmienić je przed wysłaniem.</p>
                    @break
                @case(5)
                    <div class="field"><label for="price_mode">Rodzaj ceny</label><select id="price_mode" name="price_mode" data-price-mode required>
                        <option value="">Wybierz rodzaj ceny</option>
                        @foreach(\App\Modules\Listings\ListingInput::priceModes($data['kind']) as $value)
                            <option value="{{ $value }}" @selected(old('price_mode',$data['price_mode'] ?? '') === $value)>{{ config('listings.price_modes.'.$value) }}</option>
                        @endforeach
                    </select></div>
                    <div class="input-grid">
                        <x-ui.field name="price" label="Kwota w PLN" :value="$data['price'] ?? ''" inputmode="decimal" maxlength="20" data-price-from />
                        <x-ui.field name="price_to" label="Kwota maksymalna w PLN" :value="$data['price_to'] ?? ''" inputmode="decimal" maxlength="20" data-price-to />
                    </div>
                    @break
                @case(6)
                    <div class="field"><label for="location_id">Dzielnica lub miejscowość</label><select id="location_id" name="location_id" required>
                        <option value="">Wybierz lokalizację</option>
                        @foreach($locations as $location)<option value="{{ $location->id }}" @selected((int) old('location_id',$data['location_id'] ?? 0) === $location->id)>{{ $location->name }}</option>@endforeach
                    </select></div>
                    <x-ui.field name="postal_code" label="Kod pocztowy (opcjonalnie)" :value="$data['postal_code'] ?? ''" maxlength="6" placeholder="00-001" />
                    <details class="wizard-option">
                        <summary>Przybliżone współrzędne (opcjonalnie)</summary>
                        <p class="meta">Podaj przybliżony obszar. Współrzędne zostaną zaokrąglone do dwóch miejsc po przecinku.</p>
                        <div class="input-grid">
                            <x-ui.field name="latitude" label="Szerokość geograficzna" :value="$data['latitude'] ?? ''" inputmode="decimal" />
                            <x-ui.field name="longitude" label="Długość geograficzna" :value="$data['longitude'] ?? ''" inputmode="decimal" />
                        </div>
                    </details>
                    <div class="field"><label for="visibility">Widoczność</label><select id="visibility" name="visibility">
                        <option value="public" @selected(old('visibility',$data['visibility'] ?? 'public') === 'public')>W katalogu publicznym</option>
                        <option value="unlisted" @selected(old('visibility',$data['visibility'] ?? '') === 'unlisted')>Tylko pod bezpośrednim adresem</option>
                    </select></div>
                    @if($guestPublication)
                        <x-ui.field name="guest_contact_name" label="Imię lub nazwa kontaktowa" :value="$data['guest_contact_name'] ?? ''" required maxlength="80" />
                        <p class="meta">Wiadomości otrzymasz przez portal. Adres e-mail pozostaje prywatny.</p>
                    @endif
                    <label class="operation-confirm"><input type="checkbox" name="phone_public" value="1" @checked(old('phone_public',$data['phone_public'] ?? null))> Udostępnij numer zweryfikowanym użytkownikom portalu.</label>
                    <x-ui.field name="phone" label="Numer telefonu do kontaktu" type="tel" :value="$data['phone'] ?? ''" autocomplete="tel" maxlength="16" />
                    @if($companyAvailable)<label class="operation-confirm"><input type="checkbox" name="company" value="1" @checked(old('company',$data['company'] ?? null))> Pokaż nazwę mojego przedsiębiorstwa w ogłoszeniu.</label>@endif
                    @break
                @case(7)
                    <article class="wizard-preview">
                        <p class="meta">{{ $categoryLabel }} · {{ $locationLabel }}</p>
                        <h3>{{ $data['title'] }}</h3>
                        <p class="price">{{ \App\Modules\Listings\ListingPrice::label($data['price_mode'], $data['price_grosze'] ?? null, $data['price_to_grosze'] ?? null) }}</p>
                        @if(count($images))
                            <div class="preview-photos">@foreach($images as $image)<img src="{{ $image->url($listing, public: false) }}" width="200" height="140" alt="" loading="lazy">@endforeach</div>
                        @endif
                        <p class="description">{{ $data['description'] }}</p>
                        <x-listing.parameters :definitions="$definitions" :parameters="$listing->working()['parameters'] ?? []" />
                        @if($data['phone_public'])<p class="meta">Numer dostępny po zalogowaniu i weryfikacji e-maila.</p>@endif
                    </article>
                    @break
                @case(8)
                    <fieldset class="check-list"><legend>Dostępne warianty</legend>
                        <label class="wizard-choice"><input type="radio" name="variant" value="standard" checked required>
                            <span><strong>{{ $guestPublication && ! $listing->guest_verified_at ? 'Potwierdzenie adresu i moderacja' : \App\Modules\Listings\PublicationRules::label($quote['result']) }}</strong><br>
                                <span class="meta">Czas publikacji · {{ $quote['policy']['duration'] }} dni</span></span></label>
                    </fieldset>
                    @break
            @endswitch
            @if($guestPublication && ! $listing)
                @include('guest.fields')
            @endif
            <p class="draft-feedback" data-draft-feedback role="status"></p>
            <div class="wizard-actions">
                @if($listing && $step > 1)<x-ui.button :href="route($routePrefix.'wizard', [$listing->public_id,$step - 1])" secondary>Wstecz</x-ui.button>@endif
                <x-ui.button type="submit">{{ $listing ? 'Zapisz i przejdź dalej' : ($guestPublication ? 'Dodaj bez rejestracji' : 'Utwórz szkic') }}</x-ui.button>
            </div>
        </form>
        @else
            <article class="wizard-preview">
                <h3>{{ $data['title'] }}</h3>
                <p>{{ $categoryLabel }} · {{ $locationLabel }}</p>
                <p>{{ $guestPublication && ! $listing->guest_verified_at ? 'Potwierdzenie adresu i moderacja' : \App\Modules\Listings\PublicationRules::label($quote['result']) }}</p>
                @if(! $guestPublication && $quote['result'] === 'payment' && \App\Modules\Finance\Finance::mode() !== 'DISABLED')<a class="text-link" href="{{ route('monetization.prices', ['sekcja'=>'publikacja','produkt'=>$listing->publication_intent,'cel'=>$listing->public_id]) }}">Kup uprawnienie do publikacji</a>@endif
                @if($quote['policy']['moderated'] || $listing->published_at)
                    <p class="meta">Ogłoszenie pojawi się w katalogu po decyzji moderacji i publikacji z panelu.</p>
                @else
                    <p class="meta">Portal sprawdzi warunki publikacji i ewentualną potrzebę moderacji.</p>
                @endif
            </article>
            <form class="wizard-actions" action="{{ route($guestPublication && ! $listing->guest_verified_at ? 'guest.listing.link' : $routePrefix.'submit', $listing->public_id) }}" method="post" data-account-form>
                @csrf
                <input type="hidden" name="version" value="{{ $listing->edit_version }}">
                <x-ui.button :href="route($routePrefix.'wizard', [$listing->public_id,8])" secondary>Wstecz</x-ui.button>
                <x-ui.button type="submit">{{ $guestPublication && ! $listing->guest_verified_at ? 'Wyślij link potwierdzający' : ($quote['result'] === 'payment' ? 'Zachowaj oczekujące ogłoszenie' : 'Wyślij ogłoszenie') }}</x-ui.button>
            </form>
        @endif
    </section>
</x-layouts.account>
