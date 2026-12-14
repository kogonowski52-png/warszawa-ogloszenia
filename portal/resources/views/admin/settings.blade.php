<x-layouts.admin title="Ustawienia systemu">
    <section class="panel">
        <h2>Konfiguracja portalu</h2>
        <dl class="details-list">
            <div><dt>Portal</dt><dd>{{ $installation->name }}</dd></div>
            <div><dt>Profil</dt><dd>{{ $installation->id }}</dd></div>
            <div><dt>Adres instalacji</dt><dd>{{ $installation->url }}</dd></div>
            <div><dt>Waluta</dt><dd>{{ config('portal.currency') }}</dd></div>
            <div><dt>Prezentacja dat</dt><dd>{{ config('portal.display_timezone') }}</dd></div>
            <div><dt>Cache</dt><dd>{{ config('cache.default') }}</dd></div>
            <div><dt>Kolejka</dt><dd>{{ config('queue.default') }}</dd></div>
            <div><dt>Zdjęcia na ofertę</dt><dd>{{ config('portal.upload.photos') }}</dd></div>
            <div><dt>Limit przesłania</dt><dd>{{ config('portal.upload.max_kib') }} KiB</dd></div>
            <div><dt>Rejestracja</dt><dd>{{ config('portal.features.registration') ? 'Włączona' : 'Wyłączona' }}</dd></div>
            <div><dt>Tryb demonstracyjny</dt><dd>{{ config('portal.demo') ? 'Włączony' : 'Wyłączony' }}</dd></div>
            <div><dt>Skonfigurowana przerwa</dt><dd>{{ $state->maintenance_enabled ? 'Tak' : 'Nie' }}</dd></div>
        </dl>
    </section>
    <section class="panel">
        <h2>Ustawienia modułów</h2>
        <ul class="admin-rows">
            @foreach([
                ['portal.appearance','admin.appearance','Marka i informacje o portalu',[]],
                ['catalog.locations','admin.catalog.tree','Lokalizacje',['surface' => 'location']],
                ['listings.rules','admin.listings.policy','Limity i publikacje',[]],
                ['companies.manage','admin.companies.settings','Firmy',[]],
                ['requests.configure','jobs.admin.settings','Zlecenia',[]],
                ['communications.configure','admin.communications.settings','Wiadomości, szablony i powiadomienia',[]],
                ['monetization.settings','admin.monetization.index','Monetyzacja',['tab' => 'ustawienia']],
                ['adsense.configure','admin.adsense.index','Prywatność reklam i CMP',[]],
                ['admin.maintenance','admin.maintenance','Tryb konserwacji',[]],
            ] as [$permission, $destination, $label, $parameters])
                @can($permission)<li><a href="{{ route($destination, $parameters) }}">{{ $label }}</a></li>@endcan
            @endforeach
        </ul>
    </section>
</x-layouts.admin>
