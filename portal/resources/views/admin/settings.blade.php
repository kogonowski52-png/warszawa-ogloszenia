<x-layouts.admin title="Ustawienia systemu">
    <section class="panel">
        <h2>Konfiguracja portalu</h2>
        <dl class="details-list">
            <div><dt>Portal</dt><dd>{{ config('app.name') }}</dd></div>
            <div><dt>Waluta</dt><dd>{{ config('portal.currency') }}</dd></div>
            <div><dt>Prezentacja dat</dt><dd>{{ config('portal.display_timezone') }}</dd></div>
            <div><dt>Cache</dt><dd>{{ config('cache.default') }}</dd></div>
            <div><dt>Kolejka</dt><dd>{{ config('queue.default') }}</dd></div>
            <div><dt>Zdjęcia na ofertę</dt><dd>{{ config('portal.upload.photos') }}</dd></div>
            <div><dt>Limit przesłania</dt><dd>{{ config('portal.upload.max_kib') }} KiB</dd></div>
        </dl>
    </section>
</x-layouts.admin>
