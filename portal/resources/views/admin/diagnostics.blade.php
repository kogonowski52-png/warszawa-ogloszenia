<x-layouts.admin title="Diagnostyka hostingu">
    @php($bytes = static fn ($value) => number_format((int) $value / 1048576, 2, ',', ' ').' MiB')
    <p>Pomiar <time datetime="{{ $snapshot['checked_at'] }}">{{ \Illuminate\Support\Carbon::parse($snapshot['checked_at'])->timezone('Europe/Warsaw')->format('d.m.Y H:i:s') }}</time>.</p>
    <div class="admin-workspace-grid">
        <section class="panel">
            <h2>Środowisko</h2>
            <dl class="details-list">@foreach($snapshot['runtime'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value === null || $value === false ? 'Nieznany' : $value }}</dd></div>@endforeach</dl>
            <h3>Rozszerzenia PHP</h3>
            <dl class="details-list">@foreach($snapshot['extensions'] as $label => $found)<div><dt>{{ $label }}</dt><dd>{{ $found ? 'Dostępne' : 'Brak' }}</dd></div>@endforeach</dl>
        </section>
        <section class="panel">
            <h2>Usługi i zadania</h2>
            <dl class="details-list">
                <div><dt>Wersja schematu aplikacji</dt><dd>{{ $snapshot['schema'] }} wykonanych migracji</dd></div>
                <div><dt>Migracje oczekujące</dt><dd>{{ count($snapshot['pending']) }}</dd></div>
                <div><dt>Zadania w kolejce</dt><dd>{{ $snapshot['queue'] }}</dd></div>
                <div><dt>Nieudane zadania</dt><dd>{{ $snapshot['failed'] }}</dd></div>
                <div><dt>Ostatni CRON (UTC)</dt><dd>{{ $snapshot['cron']?->started_at ?? 'Brak pomiaru' }}</dd></div>
                <div><dt>Agregat finansowy (UTC)</dt><dd>{{ $snapshot['finance_rollup'] ?? 'Brak pomiaru' }}</dd></div>
                <div><dt>Agregat reklam (UTC)</dt><dd>{{ $snapshot['advertising_rollup'] ?? 'Brak pomiaru' }}</dd></div>
                <div><dt>Parametry SMTP</dt><dd>{{ $snapshot['smtp'] ? 'Ustawione' : 'Brak konfiguracji' }}</dd></div>
                <div><dt>E-maile wysłane przez kolejkę, 7 dni</dt><dd>{{ $snapshot['mail']['sent'] ?? 0 }}</dd></div>
                <div><dt>E-maile z błędami lub bez potwierdzenia, 7 dni</dt><dd>{{ ($snapshot['mail']['failed'] ?? 0) + ($snapshot['mail']['uncertain'] ?? 0) }}</dd></div>
                <div><dt>Tryb płatności</dt><dd>{{ $snapshot['finance_mode'] }}</dd></div>
                <div><dt>Ustawienie AdSense</dt><dd>{{ $snapshot['ad_mode'] }}</dd></div>
                <div><dt>Adres CMP</dt><dd>{{ $snapshot['cmp'] ? 'Skonfigurowany' : 'Brak konfiguracji' }}</dd></div>
                <div><dt>Google OAuth</dt><dd>{{ $snapshot['google'] ? 'Skonfigurowane' : 'Wyłączone' }}</dd></div>
            </dl>
        </section>
        <section class="panel">
            <h2>Baza i media</h2>
            <p>Szacowany rozmiar tabel i indeksów MySQL · {{ $bytes($snapshot['database_bytes']) }}.</p>
            <dl class="details-list">@foreach($snapshot['media'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $bytes($value) }}</dd></div>@endforeach</dl>
            <details><summary>25 największych tabel</summary>
                <dl class="details-list">@foreach($snapshot['tables'] as $row)<div><dt>{{ $row->name }}</dt><dd>{{ $bytes($row->bytes) }}</dd></div>@endforeach</dl>
            </details>
        </section>
    </div>
</x-layouts.admin>
