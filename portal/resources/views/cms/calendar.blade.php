<x-layouts.public title="Kalendarz wydarzeń">
    <div class="wrap cms-page">
        @include('cms.nav')
        <header class="cms-masthead"><div><h1>Kalendarz wydarzeń</h1><p>{{ $start->locale('pl')->translatedFormat('F Y') }}</p></div></header>
        <nav class="cms-topic-list" aria-label="Miesiąc wydarzeń">
            <a href="{{ route('cms.calendar',['miesiac'=>$start->subMonth()->format('Y-m')]) }}">Poprzedni miesiąc</a>
            <a href="{{ route('cms.calendar',['miesiac'=>$start->addMonth()->format('Y-m')]) }}">Następny miesiąc</a>
        </nav>
        @if($articles->isEmpty())<p class="panel cms-empty">Brak opublikowanych wydarzeń w tym miesiącu.</p>@else @include('cms.cards') {{ $articles->links() }} @endif
    </div>
</x-layouts.public>
