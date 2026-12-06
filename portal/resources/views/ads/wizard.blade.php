@php
    use App\Modules\Advertising\Ads;
    use App\Modules\Finance\Finance;
    $steps = Ads::STEPS;
    $title = $steps[$step - 1];
@endphp
<x-layouts.account :title="'Kreator kampanii · '.$campaign->name" focus-mode>
    <div class="ads-account">
        <header class="ads-panel-head"><div><a class="text-link" href="{{ route('ads.index') }}">Kampanie reklamowe</a><h2>{{ $title }}</h2>
            <p>Krok {{ $step }} z {{ count($steps) }} · {{ Ads::STATES[$campaign->state] }}</p></div>
            <x-ui.button :href="route('ads.details',$id)" secondary>Szczegóły kampanii</x-ui.button></header>
        <nav class="ads-steps" aria-label="Kroki kreatora">
            @foreach($steps as $label)
                <a href="{{ route('ads.wizard',[$id,$loop->iteration]) }}" @if($step === $loop->iteration) aria-current="step" @endif>
                    <span>{{ $loop->iteration }}</span>{{ $label }}</a>
            @endforeach
        </nav>

        <section class="panel ads-section">
            @if($step <= 5 && $editable)
                <form action="{{ route('ads.save',[$id,$step]) }}" method="post" class="account-form" data-ad-autosave>
                    @csrf<input type="hidden" name="revision" value="{{ $campaign->revision }}">
                    @switch($step)
                        @case(1)
                            <label>Nazwa kampanii<input name="name" maxlength="120" value="{{ old('name',$campaign->name) }}" required></label>
                            <label>Cel kampanii<textarea name="goal" maxlength="180" rows="3">{{ old('goal',$campaign->goal) }}</textarea></label>
                            @break
                        @case(2)
                            <label>Sposób rezerwacji<select name="sale_mode"><option value="rotation" @selected($campaign->sale_mode==='rotation')>Rotacja</option><option value="exclusive" @selected($campaign->sale_mode==='exclusive')>Wyłączność dla kampanii czasowej</option></select></label>
                            <fieldset class="ads-fieldset"><legend>Wybierz do pięciu powierzchni</legend>
                                <div class="ads-grid">
                                    @foreach($placements as $placement)
                                        <label class="ads-check"><input type="checkbox" name="placements[]" value="{{ $placement->id }}" @checked(in_array($placement->id, old('placements',$selected)))>
                                            <span>{{ $placement->label }}<small>{{ implode(' · ',Finance::decode($placement->formats)) }}</small></span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <a class="text-link" href="{{ route('ads.calendar') }}">Sprawdź kalendarz</a>
                            @break
                        @case(3)
                            <fieldset class="ads-fieldset"><legend>Urządzenia emisji</legend>
                                @foreach(['desktop'=>'Komputer','tablet'=>'Tablet','mobile'=>'Telefon'] as $value=>$label)
                                    <label class="ads-check"><input type="checkbox" name="devices[]" value="{{ $value }}" @checked(in_array($value,old('devices',$devices),true))>{{ $label }}</label>
                                @endforeach
                            </fieldset>
                            @break
                        @case(4)
                            <p>Pusty wybór pozwala emitować reklamę w każdym dozwolonym kontekście wybranej powierzchni. Wykluczenia obejmują podkategorie i lokalizacje podrzędne.</p>
                            <div class="ads-grid">
                                @foreach(['categories'=>'Kategorie','excluded_categories'=>'Wykluczone kategorie','locations'=>'Lokalizacje','excluded_locations'=>'Wykluczone lokalizacje'] as $key=>$label)
                                    <label>{{ $label }}<select name="{{ $key }}[]" multiple size="7">
                                        @foreach(str_contains($key,'categories') ? $categories : $locations as $node)
                                            <option value="{{ $node->id }}" @selected(in_array($node->id,old($key,$targets[$key] ?? [])))>{{ $node->name }}</option>
                                        @endforeach
                                    </select></label>
                                @endforeach
                            </div>
                            @break
                        @case(5)
                            <div class="ads-grid">
                                <label>Model kampanii<select name="model">@foreach(Ads::MODELS as $value=>$label)
                                    @if(($value === 'house') === ($campaign->model === 'house'))<option value="{{ $value }}" @selected(old('model',$campaign->model)===$value)>{{ $label }}</option>@endif
                                @endforeach</select></label>
                                <label>Początek w czasie warszawskim<input type="datetime-local" name="starts_at" value="{{ old('starts_at',Ads::warsaw($campaign->starts_at,'Y-m-d\TH:i')) }}" required></label>
                                <label>Liczba dni<input type="number" name="days" min="1" max="365" value="{{ old('days',$days) }}" required></label>
                                <label>Jednostki pakietu<select name="units"><option value="">Wybierz przy modelu pakietowym</option>@foreach(Ads::PACKS as $pack)<option value="{{ $pack }}" @selected((int)old('units',$campaign->units)===$pack)>{{ number_format($pack,0,',',' ') }}</option>@endforeach</select></label>
                                <label>Budżet CPM w groszach<input type="number" name="budget_grosze" min="100" step="1" max="10000000" value="{{ old('budget_grosze',$campaign->budget_grosze) }}"></label>
                                <label>Dzienny limit wyświetleń<input type="number" name="daily_units" min="1" max="1000000" value="{{ old('daily_units',$campaign->daily_units) }}"></label>
                                <label>Emisja od godziny<input type="number" name="hour_start" min="0" max="23" value="{{ old('hour_start',$schedule['start'] ?? 0) }}"></label>
                                <label>Emisja do godziny<input type="number" name="hour_end" min="1" max="24" value="{{ old('hour_end',$schedule['end'] ?? 24) }}"></label>
                            </div>
                            <fieldset class="ads-fieldset"><legend>Dni tygodnia, pusty wybór oznacza wszystkie</legend>
                                <div class="ads-weekdays">
                                    @foreach(['Poniedziałek','Wtorek','Środa','Czwartek','Piątek','Sobota','Niedziela'] as $day)
                                        <label class="ads-check"><input type="checkbox" name="weekdays[]" value="{{ $loop->iteration }}" @checked(in_array($loop->iteration,old('weekdays',$schedule['weekdays'] ?? [])))>{{ $day }}</label>
                                    @endforeach
                                </div>
                            </fieldset>
                            @break
                    @endswitch
                    <div class="wizard-actions"><x-ui.button type="submit">Zapisz i przejdź dalej</x-ui.button><span class="meta" data-ad-save-state role="status"></span></div>
                </form>
            @elseif($step <= 5)
                <p>Ustawienia zapisano w zgłoszeniu kampanii. Materiały i stan zakupu znajdziesz w kolejnych krokach.</p>
            @elseif($step === 6)
                <h3>Dodaj statyczny materiał</h3>
                <p>Formaty JPG, PNG i WebP do 3 MB. Obrazy są zapisywane jako WebP. Nowa wersja oczekuje na osobną akceptację.</p>
                <form action="{{ route('ads.upload',$id) }}" method="post" enctype="multipart/form-data" class="account-form" data-ad-generator-form>@csrf
                    <div class="ads-grid">
                        <label>Tytuł<input name="title" maxlength="100" value="{{ old('title') }}" required></label>
                        <label>Format<select name="format" required>@foreach($formats as $format)<option value="{{ $format->code }}" data-width="{{ $format->width }}" data-height="{{ $format->height }}" @selected(old('format')===$format->code)>{{ $format->label }}</option>@endforeach</select></label>
                        <label>Urządzenie<select name="device"><option value="all">Zgodne z formatem</option>@foreach(['desktop'=>'Komputer','tablet'=>'Tablet','mobile'=>'Telefon'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                        <label>Poprzednia wersja<select name="previous"><option value="">Nowy materiał</option>@foreach($assets as $media)<option value="{{ $media->public_id }}">{{ $media->title }} · {{ $media->format }}</option>@endforeach</select></label>
                        <label>Plik kreacji<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
                        <label>Opis alternatywny obrazu<input name="alt" maxlength="180" value="{{ old('alt') }}"></label>
                        <label>Tekst przycisku<input name="cta" maxlength="36" value="{{ old('cta','Sprawdź ofertę') }}" required></label>
                        <label>Adres docelowy HTTPS<input type="url" name="destination" maxlength="2048" placeholder="https://" value="{{ old('destination') }}" required></label>
                    </div>
                    <label>Osobne logo reklamy natywnej<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
                    <label>Opis reklamy natywnej<textarea name="description" rows="2" maxlength="180">{{ old('description') }}</textarea></label>
                    <details class="ads-details ads-generator" data-ad-generator hidden>
                        <summary>Przygotuj baner w przeglądarce</summary>
                        <p>Grafika wykorzysta tytuł, opis i tekst przycisku z formularza. Logo pokazuje się w formatach o wysokości od 150 px.</p>
                        <div class="ads-grid">
                            <label>Układ banera<select data-ad-layout><option value="photo">Zdjęcie obok treści</option><option value="background">Zdjęcie w tle</option></select></label>
                            <label>Kolor tła<input type="color" value="#193c60" data-ad-color></label>
                            <label>Zdjęcie banera<input type="file" accept="image/jpeg,image/png,image/webp" data-ad-photo></label>
                            <label>Logo do banera<input type="file" accept="image/jpeg,image/png,image/webp" data-ad-logo></label>
                        </div>
                        <button class="btn btn-secondary" type="button">Wygeneruj statyczny baner</button>
                        <p role="status" class="meta"></p>
                        <canvas role="img" aria-label="Podgląd wygenerowanego banera" hidden></canvas>
                    </details>
                    <x-ui.button type="submit">Dodaj materiał</x-ui.button>
                </form>
                <details class="ads-details"><summary>Użyj materiału z biblioteki</summary>
                    <form method="post" action="{{ route('ads.attach',$id) }}" class="account-form">@csrf
                        <label>Identyfikator kreacji<input name="creative" maxlength="26" required></label>
                        <x-ui.button type="submit" secondary>Dołącz materiał</x-ui.button>
                    </form>
                </details>
            @elseif($step === 7)
                <h3>Adresy do sprawdzenia</h3>
                <p>Każdy adres HTTPS jest częścią wersji kreacji i podlega moderacji. Aby zmienić adres, dodaj nową wersję w kroku Materiały.</p>
                @forelse($assets as $media)<div class="ads-list-row"><strong>{{ $media->title }}</strong><span class="ads-url">{{ $media->destination }}</span></div>
                @empty<p>Dodaj materiał z jego adresem docelowym.</p>@endforelse
            @elseif($step === 8)
                <h3>Podgląd materiałów</h3>
                <div data-ad-preview data-size="desktop">
                    <div class="wizard-actions" role="group" aria-label="Urządzenie podglądu">
                        <button class="btn btn-secondary" type="button" data-ad-size="desktop" aria-pressed="true">Komputer</button>
                        <button class="btn btn-secondary" type="button" data-ad-size="tablet" aria-pressed="false">Tablet</button>
                        <button class="btn btn-secondary" type="button" data-ad-size="mobile" aria-pressed="false">Telefon</button>
                    </div>
                    <div class="ads-preview-frame">
                        @forelse($assets as $media)
                            <article class="ads-preview-card" data-ad-preview-device="{{ $media->device }}"><div class="ad-disclosure"><span class="ad-label">Podgląd reklamy</span><strong>{{ $advertiser->public_name }}</strong></div>
                                @if($media->storage_key)<img src="{{ route('ads.media',$media->public_id) }}" width="{{ $media->width }}" height="{{ $media->height }}" alt="{{ $media->alt }}">@endif
                                @if($media->format === 'native')<div class="ad-native-copy">
                                    @if($media->logo_key)<img class="ad-native-logo" src="{{ route('ads.media',[$media->public_id,'variant'=>'logo']) }}" width="48" height="48" alt="">@endif
                                    <strong>{{ $media->title }}</strong><span>{{ $media->description }}</span><span class="ad-cta">{{ $media->cta }}</span></div>@endif
                            </article>
                        @empty<p>Dodaj materiały w kroku szóstym.</p>@endforelse
                    </div>
                </div>
            @else
                <h3>{{ $step === 9 ? 'Zamówienie i warunki' : 'Rezerwacja i płatność' }}</h3>
                <dl class="mon-facts">
                    <div><dt>Reklamodawca</dt><dd>{{ $advertiser->public_name }}</dd></div>
                    <div><dt>Model</dt><dd>{{ Ads::MODELS[$campaign->model] }}</dd></div>
                    <div><dt>Okres</dt><dd>{{ Ads::warsaw($campaign->starts_at) }} – {{ Ads::warsaw($campaign->ends_at) }}</dd></div>
                    <div><dt>Materiały</dt><dd>{{ $assets->count() }}</dd></div>
                    @if($booking)<div><dt>Ostatnia rezerwacja</dt><dd>{{ $booking->state }} · {{ Ads::warsaw($booking->hold_until) }}</dd></div>@endif
                </dl>
                @if(in_array($campaign->state,['draft','changes'],true))
                    <p>Przed zakupem zgłoś kampanię z materiałami do moderacji. Rezerwacja czasu nie stanowi gwarancji liczby wyświetleń.</p>
                    <form method="post" action="{{ route('ads.act',$id) }}">@csrf<input type="hidden" name="operation" value="submit"><x-ui.button type="submit">Zgłoś kampanię</x-ui.button></form>
                @elseif($booking?->order_public_id && in_array($booking->state,['held','confirmed','review'],true))
                    <x-ui.button :href="route('finance.order',$booking->order_public_id)">Przejdź do zamówienia</x-ui.button>
                @elseif($campaign->model === 'house')
                    <p>To kampania własna. Po akceptacji emituje się jako uzupełnienie wolnej powierzchni.</p>
                @elseif(! $sales)
                    <p>Zakup kampanii jest obecnie niedostępny.</p>
                @elseif($quotes === [])
                    <p>Cennik nie zawiera aktualnego produktu dla tych parametrów lub konto nie ma uprawnień do zakupu.</p>
                @else
                    <p>Koszyk blokuje miejsce na czas wskazany w kalendarzu. Płatność i akceptacja moderacji są osobnymi warunkami emisji.</p>
                    @foreach($quotes as $quote)
                        <form class="ads-list-row" method="post" action="{{ route('finance.cart.add') }}">@csrf
                            <input type="hidden" name="sku" value="{{ $quote['sku'] }}"><input type="hidden" name="target" value="{{ $id }}"><input type="hidden" name="quantity" value="1">
                            <strong>{{ $quote['name'] }} · {{ Finance::zl($quote['gross']) }}</strong>
                            @include('ads.bundle-benefits', ['benefits' => $quote['benefits']])
                            @if($step === 10)<x-ui.button type="submit">Zarezerwuj i przejdź do koszyka</x-ui.button>@endif
                        </form>
                    @endforeach
                @endif
            @endif
        </section>
        <div class="wizard-actions">
            @if($step > 1)<x-ui.button :href="route('ads.wizard',[$id,$step-1])" secondary>Poprzedni krok</x-ui.button>@endif
            @if($step < count($steps) && ($step > 5 || ! $editable))<x-ui.button :href="route('ads.wizard',[$id,$step+1])">Następny krok</x-ui.button>@endif
        </div>
    </div>
</x-layouts.account>
