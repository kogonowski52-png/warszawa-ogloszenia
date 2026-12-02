@props(['title'])
<!doctype html>
<html lang="pl">
<head><x-layouts.head :title="$title" private /></head>
<body class="admin-body">
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <div class="admin-shell">
        <aside class="admin-side">
            <img src="{{ asset(config('portal.logo_asset')) }}" alt="{{ config('app.name') }}" width="167" height="46">
            <p class="admin-caption">Administracja</p>
            <nav aria-label="Panel administracyjny">
                <p>Przegląd</p>
                <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif><x-ui.icon name="grid" /> Pulpit</a>
                <p>Operacje</p>
                <a href="{{ route('admin.queues') }}" @if(request()->routeIs('admin.queues')) aria-current="page" @endif><x-ui.icon name="list" /> Kolejka zadań</a>
                <a href="{{ route('admin.audit') }}" @if(request()->routeIs('admin.audit')) aria-current="page" @endif><x-ui.icon name="clock" /> Dziennik audytu</a>
                <p>Konfiguracja</p>
                <a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif><x-ui.icon name="sliders" /> Ustawienia systemu</a>
            </nav>
            <a class="admin-return" href="{{ rtrim(route('home'), '/') }}/">Przejdź do portalu <x-ui.icon name="arrow" /></a>
        </aside>
        <main class="admin-main" id="tresc" tabindex="-1">
            <header><span>Panel systemowy</span><h1>{{ $title }}</h1></header>
            {{ $slot }}
        </main>
    </div>
</body>
</html>
