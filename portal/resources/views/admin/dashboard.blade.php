<x-layouts.admin title="Pulpit">
    <dl class="stats">
        <div><dt>Widoczne ogłoszenia</dt><dd>{{ $publishedCount }}</dd></div>
        <div><dt>Zadania w bazie</dt><dd>{{ $queueCount }}</dd></div>
        <div><dt>Zdarzenia systemowe</dt><dd>{{ $auditCount }}</dd></div>
    </dl>
    <section class="panel"><h2>Operacje</h2>
        <p>Stan kolejki bazy danych i ostatnie zdarzenia systemowe.</p>
        <div class="admin-links"><x-ui.button :href="route('admin.queues')" secondary>Kolejka</x-ui.button><x-ui.button :href="route('admin.audit')" secondary>Dziennik audytu</x-ui.button></div>
    </section>
</x-layouts.admin>
