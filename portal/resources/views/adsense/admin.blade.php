<x-layouts.admin title="AdSense i zarządzanie zgodami">
    <div class="adsense-admin">
    <nav class="tabs" aria-label="Sekcje AdSense">
        @if($configure)<a href="#emisja">Emisja</a><a href="#powierzchnie">Powierzchnie</a><a href="#trasy">Trasy</a>@endif
        @if($moderate)<a href="#kwalifikacja">Kwalifikacja</a><a href="#kategorie">Kategorie</a>@endif
        @if($reports)<a href="#raporty">Raporty</a>@endif
    </nav>
    @if($configure)
        <section class="panel" id="emisja">
            <h2>Emisja i diagnostyka</h2>
            <dl class="facts">
                <dt>Tryb zapisany</dt><dd>{{ $settings->mode }}</dd>
                <dt>Bramka hostingu LIVE</dt><dd>{{ $liveApproved ? 'Zatwierdzona w konfiguracji' : 'Zablokowana' }}</dd>
                <dt>Certyfikowany CMP</dt><dd>{{ $cmp && $settings->cmp_id ? 'Skonfigurowany. Sprawdź sygnał TCF w przeglądarce.' : 'Wymaga konfiguracji' }}</dd>
                <dt>Jednostki aktywne</dt><dd>{{ $placements->where('enabled', true)->whereNotNull('unit')->count() }} / {{ $placements->count() }}</dd>
                <dt>ads.txt</dt>
                <dd>
                    @if(\App\Modules\Advertising\AdSense\Settings::publisher($settings->publisher))
                        <a href="{{ route('admin.adsense.ads-txt') }}">Pobierz wpis ads.txt</a>
                        <p>Dodaj wpis do istniejącego /ads.txt w katalogu głównym domeny i sprawdź stan w Google.</p>
                    @else
                        Ustaw identyfikator wydawcy, aby pobrać wpis.
                    @endif
                </dd>
            </dl>
            <form method="post" action="{{ route('admin.adsense.update', 'settings') }}" class="flow">
                @csrf
                <label>Tryb emisji <select name="mode">
                    <option value="off" @selected($settings->mode === 'off')>Wyłączona</option>
                    <option value="test" @selected($settings->mode === 'test')>Test lokalny</option>
                    <option value="live" @selected($settings->mode === 'live') @disabled(! $liveApproved)>LIVE</option>
                </select></label>
                <label>Identyfikator wydawcy <input name="publisher" placeholder="pub-0000000000000000" maxlength="20" value="{{ $settings->publisher }}"></label>
                <label>Kolejność po kampaniach płatnych <select name="fallback_order">
                    <option value="house_first" @selected($settings->fallback_order === 'house_first')>Kampania własna, potem AdSense</option>
                    <option value="adsense_first" @selected($settings->fallback_order === 'adsense_first')>AdSense, potem kampania własna</option>
                </select></label>
                <label>Identyfikator IAB CMP <input type="number" name="cmp_id" min="1" max="4095" value="{{ $settings->cmp_id }}"></label>
                <label>Ścieżka skryptu CMP na skonfigurowanym hoście <input name="cmp_path" maxlength="250" value="{{ $settings->cmp_path }}"></label>
                <label>Retencja surowych zdarzeń kampanii własnych (dni) <input type="number" name="retention_days" min="30" max="365" value="{{ $settings->retention_days }}" required></label>
                <label>Powód zmiany <input name="reason" minlength="4" maxlength="500" required></label>
                <div><x-ui.button type="submit">Zapisz emisję</x-ui.button></div>
            </form>
        </section>

        <section class="panel" id="powierzchnie">
            <h2>Powierzchnie i jednostki</h2>
            @foreach($placements as $placement)
                <details>
                    <summary>{{ $placement->label }} · {{ $placement->enabled && $placement->available ? 'włączona' : 'wyłączona' }}</summary>
                    <form class="flow" method="post" action="{{ route('admin.adsense.update', 'placement') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $placement->id }}">
                        <label>Emisja AdSense <select name="enabled"><option value="0" @selected(! $placement->enabled)>Wyłączona</option><option value="1" @selected($placement->enabled)>Włączona</option></select></label>
                        <label>Identyfikator jednostki <input name="unit" inputmode="numeric" pattern="[0-9]{1,20}" value="{{ $placement->unit }}"></label>
                        @include('adsense.reason', ['label' => 'Zapisz powierzchnię'])
                    </form>
                </details>
            @endforeach
        </section>
        <section class="panel" id="trasy">
            <h2>Trasy publiczne</h2>
            @foreach($routes as $route)
                <details>
                    <summary>{{ $route->route }} · {{ $route->enabled ? 'dopuszczona' : 'zablokowana' }}</summary>
                    <form class="flow" method="post" action="{{ route('admin.adsense.update', 'route') }}">
                        @csrf
                        <input type="hidden" name="route" value="{{ $route->route }}">
                        <label>Emisja na trasie <select name="enabled"><option value="0" @selected(! $route->enabled)>Zablokuj</option><option value="1" @selected($route->enabled)>Dopuść</option></select></label>
                        @include('adsense.reason', ['label' => 'Zapisz trasę'])
                    </form>
                </details>
            @endforeach
        </section>
    @endif
    @if($moderate)
        <section class="panel" id="kwalifikacja">
            <h2>Kwalifikacja publicznej wersji treści</h2>
            <form method="get" action="{{ route('admin.adsense.index') }}#kwalifikacja" class="flow">
                <label>Typ treści <select name="type">
                    @foreach(\App\Modules\Advertising\AdSense\Admin::REVIEW_TYPES as $type => $label)
                        <option value="{{ $type }}" @selected(($subject['type'] ?? '') === $type)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <label>Publiczny identyfikator <input name="public_id" required maxlength="26" value="{{ $subject['public_id'] ?? '' }}"></label>
                <div><x-ui.button type="submit" secondary>Znajdź wersję</x-ui.button></div>
            </form>
            @if($review)
                @if($publicUrl)<p><a href="{{ $publicUrl }}">Otwórz wersję publiczną do sprawdzenia</a></p>@endif
                <p>Stan wersji: {{ $previousDecision ? ($previousDecision->approved ? 'dopuszczona' : 'zablokowana') : 'oczekuje na decyzję' }}.</p>
                <form method="post" action="{{ route('admin.adsense.update', 'review') }}" class="flow">
                    @csrf
                    <input type="hidden" name="type" value="{{ $subject['type'] }}">
                    <input type="hidden" name="public_id" value="{{ $subject['public_id'] }}">
                    <input type="hidden" name="revision" value="{{ $review['revision'] }}">
                    <label>Powód decyzji <input name="reason" minlength="4" maxlength="500" required></label>
                    <div class="wizard-actions">
                        <x-ui.button type="submit" name="approved" value="1">Dopuść tę wersję</x-ui.button>
                        <x-ui.button type="submit" name="approved" value="0" secondary>Zablokuj tę wersję</x-ui.button>
                    </div>
                </form>
            @elseif(isset($subject['public_id']))
                <p>Treść nie ma publicznej wersji dostępnej do kwalifikacji.</p>
            @endif
        </section>
        <section class="panel" id="kategorie">
            <h2>Kategorie i podkategorie</h2>
            @foreach($categories as $category)
                <details>
                    <summary>{{ $category->name }} ({{ $category->slug }}) · {{ $category->allowed === null ? 'dziedziczy' : ($category->allowed ? 'dopuszczona' : 'zablokowana') }}</summary>
                    <form method="post" action="{{ route('admin.adsense.update', 'category') }}" class="flow">
                        @csrf
                        <input type="hidden" name="id" value="{{ $category->id }}">
                        <p>Polityka kategorii portalu: {{ $category->ad_policy }}.</p>
                        <label>Kwalifikacja <select name="allowed">
                            <option value="inherit" @selected($category->allowed === null)>Dziedzicz</option>
                            <option value="0" @selected($category->allowed !== null && ! $category->allowed)>Zablokuj</option>
                            <option value="1" @selected((bool) $category->allowed)>Dopuść</option>
                        </select></label>
                        @include('adsense.reason', ['label' => 'Zapisz kategorię'])
                    </form>
                </details>
            @endforeach
            {{ $categories->fragment('kategorie')->links('components.ui.pagination') }}
        </section>
    @endif
    @if($reports)
        <section class="panel" id="raporty">
            <h2>Zewnętrzne raporty AdSense</h2>
            <p>Szacowane zarobki Google są przechowywane oddzielnie od rozliczeń kampanii portalu.</p>
            <p>Raport API: {{ $api ? 'konfiguracja OAuth obecna' : 'konfiguracja OAuth nieuzupełniona' }}.</p>
            @if($settings->publisher)
                @foreach(['api' => 'Pobierz z AdSense Management API', 'csv' => 'Importuj CSV'] as $source => $label)
                    @continue($source === 'api' && ! $api)
                    <form method="post" action="{{ route('admin.adsense.report', $source) }}" enctype="multipart/form-data" class="flow">
                        @csrf
                        <fieldset class="flow">
                            <legend>{{ $label }}</legend>
                            <label>Od <input name="from" type="date" required></label>
                            <label>Do <input name="until" type="date" required></label>
                            <label>Waluta raportu <input name="currency" value="PLN" maxlength="3" pattern="[A-Z]{3}" required></label>
                            @if($source === 'csv')<label>Plik CSV <input name="report_csv" type="file" accept=".csv,text/csv" required></label>@endif
                            <div><x-ui.button type="submit">{{ $label }}</x-ui.button></div>
                        </fieldset>
                    </form>
                @endforeach
            @endif
            <div class="table-wrap">
                <table>
                    <caption>Dzienne dane wydawcy {{ $settings->publisher }}</caption>
                    <thead><tr><th scope="col">Data</th><th scope="col">Wyświetlenia</th><th scope="col">Kliknięcia</th><th scope="col">Kwota szacowana</th><th scope="col">Źródło</th></tr></thead>
                    <tbody>@forelse($rows as $row)
                        <tr><td>{{ $row->day }}</td><td>{{ $row->impressions }}</td><td>{{ $row->clicks }}</td><td>{{ number_format($row->earnings_micros / 1000000, 6, ',', ' ') }} {{ $row->currency }}</td><td>{{ strtoupper($row->source) }}</td></tr>
                    @empty<tr><td colspan="5">Brak zaimportowanych danych.</td></tr>@endforelse</tbody>
                </table>
            </div>
            {{ $rows->fragment('raporty')->links('components.ui.pagination') }}
            <h3>Rozmiar danych reklamowych</h3>
            <ul>@foreach($storage as $table)<li>{{ $table->name }} · {{ number_format($table->bytes / 1048576, 2, ',', ' ') }} MiB (szacunek MySQL)</li>@endforeach</ul>
        </section>
    @endif
    </div>
</x-layouts.admin>
