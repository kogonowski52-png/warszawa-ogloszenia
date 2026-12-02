<header class="site-header">
    <div class="top-line">
        <div class="wrap">Ogłoszenia z Warszawy i okolic</div>
    </div>
    <div class="wrap header-main">
        <a class="brand" href="{{ rtrim(route('home'), '/') }}/" aria-label="Warszawa Usługi, strona główna">
            <img src="{{ asset(config('portal.logo_asset')) }}" alt="" width="167" height="46">
        </a>
        <a class="location-link" href="{{ route('home') }}#lokalizacje"><x-ui.icon name="pin" /> Warszawa i okolice</a>
        <div class="header-actions">
            @auth
                <x-ui.button :href="route('account')" secondary>Moje konto</x-ui.button>
            @else
                <x-ui.button :href="route('login')" secondary>Zaloguj się</x-ui.button>
            @endauth
            <x-ui.button :href="route('search')"><x-ui.icon name="search" /> Szukaj ogłoszeń</x-ui.button>
        </div>
    </div>
    <div class="nav-band">
        <nav class="wrap site-nav" aria-label="Menu główne">
            <a href="{{ route('categories') }}"><x-ui.icon name="grid" /> Kategorie</a>
            <a href="{{ route('search') }}">Ogłoszenia</a>
            <a href="{{ route('home') }}#lokalizacje">Lokalizacje</a>
        </nav>
    </div>
</header>
<nav class="mobile-nav" aria-label="Nawigacja mobilna">
    <a href="{{ rtrim(route('home'), '/') }}/" @if(request()->routeIs('home')) aria-current="page" @endif><x-ui.icon name="home" /> Start</a>
    <a href="{{ route('search') }}" @if(request()->routeIs('search')) aria-current="page" @endif><x-ui.icon name="search" /> Szukaj</a>
    <a href="{{ route('categories') }}" @if(request()->routeIs('categories')) aria-current="page" @endif><x-ui.icon name="grid" /> Kategorie</a>
    <a href="{{ route(auth()->check() ? 'account' : 'login') }}" @if(request()->routeIs('account*', 'login')) aria-current="page" @endif><x-ui.icon name="user" /> Konto</a>
</nav>
