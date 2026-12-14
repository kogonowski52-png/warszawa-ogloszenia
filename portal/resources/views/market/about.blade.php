<x-layouts.public title="O portalu">
    @php($appearance = \App\Modules\Core\Appearance::get())
    <div class="wrap page">
        <x-ui.breadcrumb label="O portalu" />
        <header class="page-hero"><h1>{{ $appearance['brand_name'] }}</h1><p>Lokalny portal ogłoszeń, usług, firm i zleceń z {{ $installation->genitiveArea }}.</p></header>
        <div class="premium-support">
            <section class="panel" id="pomoc">
                <h2>Pomoc i kontakt</h2>
                <p>Skorzystaj z <a class="text-link" href="{{ route('search') }}">wyszukiwarki ogłoszeń</a>, <a class="text-link" href="{{ route('companies.index') }}">katalogu firm</a> albo <a class="text-link" href="{{ route('jobs.index') }}">giełdy zleceń</a>. Zgłoszenie oferty lub profilu firmy znajdziesz na stronie danej oferty lub firmy.</p>
                @if($appearance['operator_name'] ?? null)<p>Operator portalu · {{ $appearance['operator_name'] }}</p>@endif
                @if($email = ($appearance['contact_email'] ?? config('portal.contact_email')))<p><a class="text-link" href="mailto:{{ $email }}">{{ $email }}</a></p>@endif
            </section>
            <section class="panel" id="dane">
                <h2>Prywatność i dane konta</h2>
                <p>Ustawienia reklam i plików cookies zmienisz w <a class="text-link" href="{{ route('privacy.center') }}">centrum prywatności</a>. Eksport danych i zamknięcie konta znajdziesz w <a class="text-link" href="{{ route('security.index') }}">ustawieniach bezpieczeństwa</a>.</p>
            </section>
        </div>
    </div>
</x-layouts.public>
