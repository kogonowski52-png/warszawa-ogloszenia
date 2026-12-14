<!doctype html>
<html lang="pl">
<head><x-layouts.head title="Przerwa techniczna" private /></head>
<body class="portal-premium">
    <main class="wrap page">
        <section class="panel">
            <h1>Przerwa techniczna</h1>
            <p>{{ $message }}</p>
            @if($end)<p>Planowane zakończenie <time datetime="{{ $end->toAtomString() }}">{{ $end->copy()->timezone($installation->displayTimezone)->format('d.m.Y H:i') }}</time>.</p>@endif
            <a class="text-link" href="{{ route('login') }}">Logowanie</a>
        </section>
    </main>
</body>
</html>
