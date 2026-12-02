<x-layouts.admin title="Kolejka zadań">
    <dl class="stats">
        <div><dt>Zadania w tabeli kolejki</dt><dd>{{ $queueCount }}</dd></div>
        <div><dt>Nieudane zadania</dt><dd>{{ $failedCount }}</dd></div>
    </dl>
</x-layouts.admin>
