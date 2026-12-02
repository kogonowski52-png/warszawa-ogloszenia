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
                @can('users.read')
                    <p>Konta</p>
                    <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><x-ui.icon name="user" /> Użytkownicy</a>
                @endcan
                @can('listings.manage')
                    <p>Rynek</p>
                    <a href="{{ route('admin.listings.index') }}" @if(request()->routeIs('admin.listings.*')) aria-current="page" @endif><x-ui.icon name="list" /> Ogłoszenia</a>
                @endcan
                @if(auth()->user()->can('admin.queue') || auth()->user()->can('admin.audit'))<p>Operacje</p>@endif
                @can('admin.queue')<a href="{{ route('admin.queues') }}" @if(request()->routeIs('admin.queues')) aria-current="page" @endif><x-ui.icon name="list" /> Kolejka zadań</a>@endcan
                @can('admin.audit')<a href="{{ route('admin.audit') }}" @if(request()->routeIs('admin.audit')) aria-current="page" @endif><x-ui.icon name="clock" /> Dziennik audytu</a>@endcan
                @can('admin.settings')<p>Konfiguracja</p>
                <a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif><x-ui.icon name="sliders" /> Ustawienia systemu</a>@endcan
            </nav>
            <a class="admin-return" href="{{ rtrim(route('home'), '/') }}/">Przejdź do portalu <x-ui.icon name="arrow" /></a>
            <form method="post" action="{{ route('logout') }}">@csrf <x-ui.button type="submit" secondary>Wyloguj się</x-ui.button></form>
        </aside>
        <main class="admin-main" id="tresc" tabindex="-1">
            <header><span>Panel systemowy</span><h1>{{ $title }}</h1></header>
            <x-ui.form-feedback />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
