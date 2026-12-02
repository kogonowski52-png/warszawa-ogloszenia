<x-layouts.admin title="Pulpit">
    <dl class="stats">
        <div><dt>Widoczne ogłoszenia</dt><dd>{{ $publishedCount }}</dd></div>
        @can('admin.queue')<div><dt>Zadania w bazie</dt><dd>{{ $queueCount }}</dd></div>@endcan
        @can('admin.audit')<div><dt>Zdarzenia systemowe</dt><dd>{{ $auditCount }}</dd></div>@endcan
        @can('users.read')<div><dt>Konta aktywne</dt><dd>{{ $activeUsers }}</dd></div>@endcan
    </dl>
    <section class="panel"><h2>Operacje</h2>
        <p>Przejdź do funkcji dostępnych dla Twojej roli.</p>
        <div class="admin-links">@can('users.read')<x-ui.button :href="route('admin.users.index')" secondary>Użytkownicy</x-ui.button>@endcan @can('admin.queue')<x-ui.button :href="route('admin.queues')" secondary>Kolejka</x-ui.button>@endcan @can('admin.audit')<x-ui.button :href="route('admin.audit')" secondary>Dziennik audytu</x-ui.button>@endcan</div>
    </section>
</x-layouts.admin>
