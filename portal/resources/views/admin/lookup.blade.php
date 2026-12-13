<x-layouts.admin title="Wyszukiwarka administracyjna">
    <div class="admin-workspace-grid">
        @if($term === '')
            <section class="panel"><h2>Wyszukaj rekord</h2><p>Wpisz identyfikator, tytuł, nazwę lub numer dokumentu w polu u góry.</p></section>
        @elseif($groups === [])
            <x-ui.empty title="Brak wyników" description="Sprawdź identyfikator lub wpisz początek tytułu albo nazwy." />
        @else
            @foreach($groups as $label => $entries)
                <section class="panel">
                    <h2>{{ $label }}</h2>
                    <ul class="admin-results">
                        @foreach($entries as $entry)
                            <li>
                                <a class="text-link" href="{{ $entry['url'] }}">{{ $entry['label'] }}</a>
                                <small>{{ $entry['reference'] }}</small>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @endif
    </div>
</x-layouts.admin>
