@php
    use App\Modules\Advertising\Ads;
    use App\Modules\Finance\Finance;
@endphp
<x-layouts.admin title="Administracja reklam">
    <div class="ads-account">
        <nav class="mon-tabs" aria-label="Administracja reklam">
            @foreach($tabs as $name=>[$label,$ability])<a href="{{ route('admin.ads.index',$name) }}" @if($name===$tab) aria-current="page" @endif>{{ $label }}</a>@endforeach
            @can('advertising.reports')<a href="{{ route('admin.ads.report') }}">Raporty</a>@endcan
            @can('finance.orders')
                <a href="{{ route('admin.finance.dashboard') }}">Finanse</a>
                @can('advertising.reports')<a href="{{ route('admin.ads.sales') }}">Sprzedaż reklam</a>@endcan
            @endcan
        </nav>
        @if($tab === 'powierzchnie')
            <section class="panel ads-section">
                <h2>Emisja w portalu</h2>
                <form method="post" action="{{ route('admin.ads.mutate','settings') }}" class="account-form">@csrf
                    <div class="ads-grid">
                        <label>Przełącznik globalny<select name="enabled"><option value="0">Wyłączona</option><option value="1" @selected($settings->enabled)>Włączona</option></select></label>
                        <label>Blokada koszyka w minutach<input name="hold_minutes" type="number" min="5" max="45" value="{{ $settings->hold_minutes }}" required></label>
                        <label>Powód zmiany<input name="reason" minlength="4" maxlength="500" required></label>
                    </div>
                    <label>Wersja warunków reklamowych<input name="terms_version" maxlength="24" value="{{ $settings->terms_version }}" required></label>
                    <label>Polityka moderacji<textarea name="content_policy" maxlength="1600" rows="3" required>{{ $settings->content_policy }}</textarea></label>
                    <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
                </form>
            </section>
            <section class="panel ads-section">
                <h2>Powierzchnie</h2>
                @foreach($placements as $row)
                    <details class="ads-details">
                        <summary>{{ $row->label }} <code>{{ $row->code }}</code> <span class="ad-label">{{ $row->enabled ? 'Aktywna' : 'Wyłączona' }}</span></summary>
                        <form method="post" action="{{ route('admin.ads.mutate','placement') }}" class="account-form">@csrf
                            <input type="hidden" name="id" value="{{ $row->id }}">
                            <div class="ads-grid">
                                <label>Nazwa<input name="label" value="{{ $row->label }}" required maxlength="100"></label>
                                <label>Pojemność rotacji<input type="number" name="capacity" min="1" max="12" value="{{ $row->capacity }}" required></label>
                                @foreach(['enabled'=>'Emisja','bookable'=>'Rezerwacja','fallback_enabled'=>'Kampanie własne jako uzupełnienie'] as $name=>$label)
                                    <label>{{ $label }}<select name="{{ $name }}"><option value="0">Wyłączone</option><option value="1" @selected($row->{$name})>Włączone</option></select></label>
                                @endforeach
                                <label>Powód zmiany<input name="reason" minlength="4" maxlength="500" required></label>
                            </div>
                            <fieldset class="ads-fieldset"><legend>Formaty</legend><div class="ads-grid">@foreach($formats as $format)
                                <label class="ads-check"><input type="checkbox" name="formats[]" value="{{ $format->code }}" @checked(in_array($format->code,Finance::decode($row->formats),true))>{{ $format->label }}</label>
                            @endforeach</div></fieldset>
                            <fieldset class="ads-fieldset"><legend>Urządzenia</legend><div class="ads-grid">@foreach(['desktop'=>'Komputer','tablet'=>'Tablet','mobile'=>'Telefon'] as $key=>$label)
                                <label class="ads-check"><input type="checkbox" name="devices[]" value="{{ $key }}" @checked(in_array($key,Finance::decode($row->devices),true))>{{ $label }}</label>
                            @endforeach</div></fieldset>
                            <x-ui.button type="submit" secondary>Zapisz powierzchnię</x-ui.button>
                        </form>
                    </details>
                @endforeach
            </section>
            <section class="panel ads-section">
                <h2>Formaty</h2>
                <details class="ads-details"><summary>Dodaj statyczny format</summary>
                    <form method="post" action="{{ route('admin.ads.mutate','format') }}" class="account-form">@csrf
                        <div class="ads-grid">
                            <label>Kod z przedrostkiem custom-<input name="code" maxlength="24" placeholder="custom-panoramiczny" required></label>
                            <label>Nazwa<input name="label" maxlength="60" required></label>
                            <label>Szerokość w pikselach<input type="number" name="width" min="100" max="1200" required></label>
                            <label>Wysokość w pikselach<input type="number" name="height" min="50" max="900" required></label>
                            <label>Limit w bajtach<input type="number" name="max_bytes" min="30000" max="250000" required></label>
                            <label>Powód zmiany<input name="reason" minlength="4" maxlength="500" required></label>
                        </div>
                        <input type="hidden" name="enabled" value="1">
                        <x-ui.button type="submit" secondary>Dodaj format</x-ui.button>
                    </form>
                </details>
                @foreach($formats as $format)<details class="ads-details"><summary>{{ $format->label }} · {{ $format->enabled ? 'aktywny' : 'wyłączony' }}</summary>
                    <form method="post" action="{{ route('admin.ads.mutate','format') }}" class="account-form">@csrf
                        <input type="hidden" name="id" value="{{ $format->code }}">
                        <div class="ads-grid"><label>Nazwa<input name="label" value="{{ $format->label }}" required maxlength="60"></label>
                            <label>Limit w bajtach<input name="max_bytes" type="number" min="30000" max="250000" value="{{ $format->max_bytes }}" required></label>
                            <label>Dostępność<select name="enabled"><option value="0">Wyłączony</option><option value="1" @selected($format->enabled)>Włączony</option></select></label>
                            <label>Powód zmiany<input name="reason" minlength="4" maxlength="500" required></label></div>
                        <x-ui.button type="submit" secondary>Zapisz format</x-ui.button>
                    </form></details>
                @endforeach
            </section>
        @elseif($tab === 'cennik')
            <section class="panel ads-section"><h2>Sprzedaż testowa</h2>
                <p>Zakup zależy także od konfiguracji portalu i środowiska finansowego.</p>
                <form method="post" action="{{ route('admin.ads.mutate','sales') }}" class="account-form">@csrf
                    <div class="ads-grid"><label>Sprzedaż reklam<select name="sales_enabled"><option value="0">Wyłączona</option><option value="1" @selected($settings->sales_enabled)>Włączona</option></select></label>
                        <label>Powód<input name="reason" minlength="4" maxlength="500" required></label></div>
                    <x-ui.button type="submit">Zapisz dostępność</x-ui.button>
                </form>
            </section>
            <section class="panel ads-section"><h2>Dodaj wersję ceny</h2>
                <form method="post" action="{{ route('admin.ads.mutate','price') }}" class="account-form">@csrf
                    <div class="ads-grid">
                        <label>Kod produktu bez przedrostka ad-<input name="sku" maxlength="36" required></label>
                        <label>Nazwa produktu<input name="name" maxlength="120" required></label>
                        <label>Model<select name="model"><option value="time">Czas</option><option value="pack">Pakiet</option><option value="cpm">CPM</option></select></label>
                        <label>Rezerwacja<select name="sale_mode"><option value="rotation">Rotacyjna</option><option value="exclusive">Wyłączna</option></select></label>
                        <label>Okres w dniach<input name="days" type="number" value="30" min="1" max="365" required></label>
                        <label>Jednostki pakietu<select name="pack_units"><option value="">Wybierz dla pakietu</option>@foreach(Ads::PACKS as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></label>
                        <label>Cena lub minimalny budżet w groszach<input name="gross" type="number" min="1" max="10000000" required></label>
                        <label>Stawka VAT<select name="tax_id" required>@foreach($taxes as $tax)<option value="{{ $tax->id }}">{{ $tax->code }} · {{ $tax->basis_points / 100 }}%</option>@endforeach</select></label>
                        <label>Stawka CPM w groszach<input name="cpm_grosze" type="number" min="1" max="100000"></label>
                        <label>Maksymalny budżet w groszach<input name="max_budget" type="number" min="100" max="10000000"></label>
                        <label>Promocje ogłoszeń w pakiecie<input name="listing_promo_units" type="number" min="0" max="10"></label>
                        <label>Promocje firmy w pakiecie<input name="company_promo_units" type="number" min="0" max="10"></label>
                        <label>Pakiet PRO<select name="pro_days">
                            <option value="0">Bez PRO</option>
                            @foreach([30,90,180,365] as $days)<option value="{{ $days }}">{{ $days }} dni PRO</option>@endforeach
                        </select></label>
                        <label>Powierzchnia<select name="ad_placement_id"><option value="">Dowolna</option>@foreach($placements as $row)<option value="{{ $row->id }}">{{ $row->label }}</option>@endforeach</select></label>
                        <label>Urządzenie<select name="ad_device"><option value="">Dowolne</option><option value="desktop">Komputer</option><option value="tablet">Tablet</option><option value="mobile">Telefon</option></select></label>
                        <label>Identyfikator kategorii<input name="category_id" type="number" min="1"></label>
                        <label>Identyfikator lokalizacji<input name="ad_location_id" type="number" min="1"></label>
                        <label>Cena obowiązuje od<input name="starts_at" type="datetime-local"></label>
                        <label>Cena obowiązuje do<input name="ends_at" type="datetime-local"></label>
                    </div>
                    <label>Opis produktu<textarea name="description" rows="2" maxlength="500" required></textarea></label>
                    <label>Powód<input name="reason" minlength="4" maxlength="500" required></label>
                    <x-ui.button type="submit">Dodaj produkt lub cenę</x-ui.button>
                </form>
            </section>
            <section class="panel ads-section"><h2>Historia cen</h2>
                @forelse($rows as $item)<div class="ads-list-row"><strong>{{ $item->name }}</strong><code>{{ $item->sku }}</code>
                    <span>{{ Finance::zl($item->gross) }} · {{ $item->period_days }} dni · {{ Ads::warsaw($item->starts_at) }}</span></div>
                @empty<p>Brak wersji cen reklamowych.</p>@endforelse {{ $rows->links('components.ui.pagination') }}
            </section>
        @elseif($tab === 'moderacja')
            <section class="panel ads-section"><h2>Kampanie i materiały</h2><p>{{ $settings->content_policy }}</p>
                @forelse($rows as $row)
                    <article class="ads-review" data-ad-campaign="{{ $row->public_id }}">
                        <header><span class="ad-label">{{ Ads::STATES[$row->state] }}</span><h3>{{ $row->name }}</h3>
                            <p>{{ $row->public_name }} · finansuje {{ $row->payer_name }} · {{ Ads::MODELS[$row->model] }}</p></header>
                        @foreach($creatives[$row->id] ?? [] as $media)
                            <details class="ads-details" @if($media->state==='submitted') open @endif>
                                <summary>{{ $media->title }} · {{ $media->format }} · {{ $media->state }}</summary>
                                <p class="ads-url">{{ $media->destination }}</p>
                                @if($media->logo_key)<img class="ad-native-logo" src="{{ route('admin.ads.media',[$media->public_id,'variant'=>'logo']) }}" width="48" height="48" alt="">@endif
                                @if($media->storage_key)<img class="ads-admin-media" src="{{ route('admin.ads.media',$media->public_id) }}" width="{{ $media->width }}" height="{{ $media->height }}" alt="{{ $media->alt }}" loading="lazy">@endif
                                <form method="post" action="{{ route('admin.ads.mutate','creative') }}" class="account-form">@csrf
                                    <input type="hidden" name="id" value="{{ $media->id }}">
                                    <div class="ads-grid"><label>Decyzja o materiale<select name="state"><option value="approved">Akceptuj</option><option value="changes">Poproś o poprawę</option><option value="rejected">Odrzuć</option><option value="blocked">Zablokuj</option></select></label>
                                        <label>Powód<input name="reason" minlength="4" maxlength="500" required></label></div>
                                    <x-ui.button type="submit" secondary>Zapisz decyzję o materiale</x-ui.button>
                                </form>
                            </details>
                        @endforeach
                        <form method="post" action="{{ route('admin.ads.mutate','campaign') }}" class="account-form">@csrf
                            <input type="hidden" name="id" value="{{ $row->id }}">
                            <div class="ads-grid"><label>Decyzja o kampanii<select name="state"><option value="approved">Akceptuj</option><option value="changes">Poproś o poprawę</option><option value="rejected">Odrzuć</option><option value="blocked">Zablokuj</option></select></label>
                                <label>Waga w rotacji<input type="number" name="weight" min="1" max="20" value="{{ $row->weight }}"></label>
                                <label>Powód<input name="reason" minlength="4" maxlength="500" required></label></div>
                            <x-ui.button type="submit">Zapisz decyzję o kampanii</x-ui.button>
                        </form>
                    </article>
                @empty<p>Brak kampanii do przeglądu.</p>@endforelse
                {{ $rows->links('components.ui.pagination') }}
            </section>
            <section class="panel ads-section"><h2>Kampania własna</h2>
                <form method="post" action="{{ route('admin.ads.mutate','house') }}" class="account-form">@csrf
                    <div class="ads-grid"><label>Identyfikator profilu reklamodawcy<input name="advertiser" type="number" min="1" required></label>
                        <label>Nazwa<input name="name" maxlength="120" required></label>
                        <label>Powód<input name="reason" minlength="4" maxlength="500" required></label></div>
                    <x-ui.button type="submit" secondary>Utwórz kampanię własną</x-ui.button>
                </form>
            </section>
        @elseif($tab === 'rezerwacje')
            <section class="panel ads-section"><div class="section-head"><h2>Rezerwacje</h2><a href="{{ route('ads.calendar') }}">Kalendarz dostępności</a></div>
                @forelse($rows as $row)<div class="ads-list-row"><strong>{{ $row->name }}</strong>
                    <span>{{ $row->state }} · {{ Ads::warsaw($row->starts_at) }} – {{ Ads::warsaw($row->ends_at) }}</span>
                    @if($row->order_public_id)@can('finance.orders')<a href="{{ route('admin.finance.order',$row->order_public_id) }}">Zamówienie</a>@endcan @endif
                </div>
                    @if($row->state === 'review' && $row->order_status === 'review')
                        @can('finance.orders')
                            <details class="ads-details"><summary>Zaproponuj nowy termin</summary>
                                <form method="post" action="{{ route('admin.ads.mutate','reschedule') }}" class="account-form">@csrf
                                    <input type="hidden" name="id" value="{{ $row->id }}">
                                    <label>Nowy początek w czasie warszawskim<input type="datetime-local" name="starts_at" required></label>
                                    <label>Powód<input name="reason" minlength="4" maxlength="500" required></label>
                                    <x-ui.button type="submit" secondary>Wyślij propozycję do panelu kampanii</x-ui.button>
                                </form>
                            </details>
                        @endcan
                    @endif
                @empty<p>Brak rezerwacji.</p>@endforelse {{ $rows->links('components.ui.pagination') }}
            </section>
            <section class="panel ads-section"><h2>Blokady terminów</h2>
                @foreach($blackouts as $item)<div class="ads-list-row"><strong>{{ $placements->firstWhere('id',$item->placement_id)?->label }}</strong>
                    <span>{{ Ads::warsaw($item->starts_at) }} – {{ Ads::warsaw($item->ends_at) }}</span><span>{{ $item->reason }}</span></div>@endforeach
                <form method="post" action="{{ route('admin.ads.mutate','blackout') }}" class="account-form">@csrf
                    <div class="ads-grid"><label>Powierzchnia<select name="id" required>@foreach($placements as $p)<option value="{{ $p->id }}">{{ $p->label }}</option>@endforeach</select></label>
                        <label>Początek w czasie warszawskim<input type="datetime-local" name="starts_at" required></label>
                        <label>Koniec w czasie warszawskim<input type="datetime-local" name="ends_at" required></label></div>
                    <label>Powód<input name="reason" minlength="4" maxlength="250" required></label>
                    <x-ui.button type="submit" secondary>Zablokuj termin</x-ui.button>
                </form>
            </section>
        @elseif($tab === 'artykuly')
            @include('ads.sponsored')
        @else
            <section class="panel ads-section"><h2>Nieważny ruch</h2>
                @forelse($reasons as $reason)<span class="ad-label">{{ $reason->reason }} · {{ $reason->quantity }}</span>
                @empty<p>Brak odrzuconych zdarzeń w bieżącym dniu.</p>@endforelse
                @foreach($events as $event)<div class="ads-list-row"><span>{{ $event->id }} · {{ $event->kind }}</span><span>{{ $event->reason }}</span><span>{{ Ads::warsaw($event->created_at) }}</span></div>@endforeach
                <form method="post" action="{{ route('admin.ads.mutate','correct') }}" class="account-form">@csrf
                    <div class="ads-grid"><label>ID wyświetlenia do skorygowania<input name="event" type="number" min="1" required></label>
                        <label>Powód<input name="reason" minlength="4" maxlength="500" required></label></div>
                    <x-ui.button type="submit" secondary>Zapisz korektę ruchu</x-ui.button>
                </form>
            </section>
            <section class="panel ads-section"><h2>Audyt i agregacja</h2>
                <form method="post" action="{{ route('admin.ads.mutate','rebuild') }}" class="account-form">@csrf
                    <label>Powód<input name="reason" minlength="4" maxlength="500" required></label><x-ui.button type="submit" secondary>Zleć odbudowę raportów</x-ui.button>
                </form>
                @forelse($rows as $event)<div class="ads-list-row"><strong>{{ $event->action }}</strong><span>{{ Ads::warsaw($event->created_at) }}</span>
                    <span>{{ Finance::decode($event->context)['reason'] ?? '' }}</span></div>
                @empty<p>Brak wpisów audytowych.</p>@endforelse {{ $rows->links('components.ui.pagination') }}
            </section>
        @endif
    </div>
</x-layouts.admin>
