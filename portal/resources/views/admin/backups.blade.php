<x-layouts.admin title="Kopie zapasowe">
    <div class="admin-workspace-grid">
        <section class="panel">
            <h2>Procedura kopii i próby odtworzenia</h2>
            <ol>
                <li>Wyeksportuj bazę tej instalacji w phpMyAdmin.</li>
                <li>Pobierz pliki z katalogu prywatnego i publicznego przez FTPS.</li>
                <li>Przechowaj zaszyfrowane archiwa poza katalogiem publicznym. Oblicz SHA-256 i zachowaj sumę z datą kopii.</li>
                <li>Odtwórz kopię na osobnej, odizolowanej instalacji. Sprawdź logowanie, dostęp do plików i historię rozliczeń.</li>
                <li>Przed odtworzeniem produkcji uzgodnij transakcje i webhooki z okresu po wykonaniu kopii.</li>
            </ol>
            <p>Ustal czas przechowania według polityki operatora oraz okresów obowiązujących dla danych rozliczeniowych. Rejestr zawiera metadane weryfikacji wykonanej przez operatora.</p>
        </section>
        <form class="panel account-form" method="post" action="{{ route('admin.backups.store') }}">
            @csrf
            <h2>Zarejestruj zweryfikowaną kopię</h2>
            <label>Zakres <select name="scope"><option value="full">Pełna instalacja</option><option value="database">Baza danych</option><option value="files">Pliki</option></select></label>
            <x-ui.field name="date" type="datetime-local" label="Czas wykonania (czas polski)" required />
            <x-ui.field name="bytes" type="number" label="Rozmiar w bajtach" min="1" max="10995116277760" required />
            <x-ui.field name="sha256" label="Suma SHA-256" minlength="64" maxlength="64" pattern="[0-9a-fA-F]{64}" required />
            <label><input type="checkbox" name="checked" value="1" required> Sprawdziłem integralność i możliwość odczytu kopii.</label>
            <x-ui.button type="submit">Zapisz w rejestrze</x-ui.button>
        </form>
    </div>
    <section class="panel">
        <h2>Historia kopii</h2>
        @forelse($records as $record)
            <p>{{ ['full'=>'Pełna instalacja','database'=>'Baza danych','files'=>'Pliki'][$record->scope] }} · {{ \Illuminate\Support\Carbon::parse($record->backup_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }} · {{ number_format($record->declared_bytes, 0, ',', ' ') }} B · {{ $record->operator ?? 'Nieaktywne konto' }}</p>
            <code class="admin-break">{{ $record->sha256 }}</code>
        @empty
            <p>Brak potwierdzonych kopii w rejestrze.</p>
        @endforelse
        {{ $records->links('components.ui.pagination') }}
    </section>
</x-layouts.admin>
