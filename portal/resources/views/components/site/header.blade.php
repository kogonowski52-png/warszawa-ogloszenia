<header class="site-header">
    <div class="top-line">
        <div class="wrap">Ogłoszenia z Warszawy i okolic</div>
    </div>
    <div class="wrap header-main">
        <a class="brand" href="{{ rtrim(route('home'), '/') }}/" aria-label="Warszawa Usługi, strona główna">
            <img src="{{ asset(config('portal.logo_asset')) }}" alt="" width="167" height="46">
        </a>
        <a class="location-link" href="{{ route('catalog.locations') }}"><x-ui.icon name="pin" /> Warszawa i okolice</a>
        @auth
            @if(auth()->user()->email_verified_at)
                @php($activityBadges = \App\Modules\Messaging\MessageViews::badges(auth()->id()))
                <nav aria-label="Wiadomości i powiadomienia" class="communication-links" data-communication-header="{{ route('messages.badges') }}"
                     data-delay="{{ \App\Modules\Messaging\CommunicationSettings::get('header_seconds') }}" data-backoff="{{ \App\Modules\Messaging\CommunicationSettings::get('backoff_seconds') }}">
                    @foreach(['messages'=>['messages.index','Wiadomości','chat'],'notifications'=>['notifications.index','Powiadomienia','bell']] as $type=>[$link,$label,$icon])
                        <a href="{{ route($link) }}" class="communication-shortcut" aria-label="{{ $label }}" @if(request()->routeIs($type.'.*')) aria-current="page" @endif>
                            <x-ui.icon :name="$icon" />
                            <span class="communication-count" data-communication-count="{{ $type }}" @if(!$activityBadges[$type]) hidden @endif>{{ $activityBadges[$type] > 99 ? '99+' : $activityBadges[$type] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        @endauth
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
            <div class="catalog-nav-pair"><a href="{{ route('categories') }}"><x-ui.icon name="grid" /> Kategorie</a>
                <button type="button" class="catalog-nav-trigger" aria-label="Otwórz megamenu kategorii" aria-haspopup="dialog" data-catalog-menu="{{ route('catalog.menu') }}">⌄</button></div>
            <a href="{{ route('search') }}">Ogłoszenia</a>
            <a href="{{ route('companies.index') }}" @if(request()->routeIs('companies.index','companies.category','companies.location','companies.show')) aria-current="page" @endif>Firmy</a>
            <a class="jobs-main-nav" href="{{ route('jobs.index') }}" @if(request()->routeIs('jobs.index','jobs.landing','jobs.show')) aria-current="page" @endif>Zlecenia</a>
            <a href="{{ route('catalog.locations') }}">Lokalizacje</a>
        </nav>
    </div>
    <dialog id="portal-catalog-menu" class="catalog-menu-dialog" aria-labelledby="catalog-menu-title">
        <header class="section-head"><h2 id="catalog-menu-title">Kategorie ogłoszeń</h2><button type="button" class="btn secondary" data-menu-close>Zamknij</button></header>
        <div data-menu-content><p role="status">Ładowanie kategorii…</p></div>
        <a class="text-link" href="{{ route('categories') }}">Przejdź do katalogu kategorii</a>
    </dialog>
</header>
<nav class="mobile-nav" aria-label="Nawigacja mobilna">
    <a href="{{ rtrim(route('home'), '/') }}/" @if(request()->routeIs('home')) aria-current="page" @endif><x-ui.icon name="home" /> Start</a>
    <a href="{{ route('search') }}" @if(request()->routeIs('search')) aria-current="page" @endif><x-ui.icon name="search" /> Szukaj</a>
    <a href="{{ route('categories') }}" @if(request()->routeIs('categories')) aria-current="page" @endif><x-ui.icon name="grid" /> Kategorie</a>
    <a href="{{ route('jobs.index') }}" @if(request()->routeIs('jobs.index','jobs.landing','jobs.show')) aria-current="page" @endif><x-ui.icon name="briefcase" /> Zlecenia</a>
    <a href="{{ route(auth()->check() ? 'account' : 'login') }}" @if(request()->routeIs('account*', 'login')) aria-current="page" @endif><x-ui.icon name="user" /> Konto</a>
</nav>
