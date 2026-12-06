@props(['title', 'canonical' => null, 'description' => null, 'image' => null, 'noindex' => true, 'bodyClass' => ''])
@php
    $start = rtrim(route('home'), '/');
    $overview = dirname($start);
    $subpage = request()->routeIs('home') ? '' : request()->path();
    $query = request()->getQueryString();
    $verified = auth()->user()?->email_verified_at;
@endphp
<!doctype html>
<html lang="pl">
<head>
    <x-layouts.head :title="$title" :description="$description" :noindex="true" />
    <link rel="stylesheet" href="{{ asset('design/premium.css') }}">
</head>
<body @class(['public-body', 'premium', 'premium-'.$premiumVariant, 'premium-page-'.request()->route()?->getName(), $bodyClass])>
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <aside class="p-review" aria-label="Przełączanie podglądu">
        <div class="p-shell">
            <a href="{{ $overview }}/">Podgląd demonstracyjny</a>
            <nav aria-label="Warianty projektu">
                @foreach($premiumNames as $variant => $name)
                    <a href="{{ $overview.'/'.$variant.'/'.$subpage.($query ? '?'.$query : '') }}" aria-label="{{ $name }}" @if($premiumVariant === $variant) aria-current="true" @endif>
                        {{ strtoupper($variant) }} <span>{{ $name }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>
    <header class="p-header">
        <div class="p-shell p-head-main">
            <a class="p-brand" href="{{ $start }}/" aria-label="Warszawa Usługi, strona główna"><img src="{{ asset(config('portal.logo_asset')) }}" width="167" height="46" alt="Warszawa Usługi"></a>
            <a class="p-location" href="{{ route('catalog.locations') }}"><x-ui.icon name="pin" /><span>Warszawa i okolice</span></a>
            <div class="p-header-actions">
                <a class="p-icon-link" href="{{ route('favorites') }}" aria-label="Ulubione"><x-ui.icon name="heart" :size="22" /></a>
                @if($verified)
                    @php($activityBadges = \App\Modules\Messaging\MessageViews::badges(auth()->id()))
                    <nav class="p-activity" aria-label="Wiadomości i powiadomienia" data-communication-header="{{ route('messages.badges') }}" data-delay="{{ \App\Modules\Messaging\CommunicationSettings::get('header_seconds') }}" data-backoff="{{ \App\Modules\Messaging\CommunicationSettings::get('backoff_seconds') }}">
                        @foreach(['messages'=>['messages.index','Wiadomości','chat'],'notifications'=>['notifications.index','Powiadomienia','bell']] as $type=>[$link,$label,$icon])
                            <a class="p-icon-link" href="{{ route($link) }}" aria-label="{{ $label }}"><x-ui.icon :name="$icon" />
                                <span class="communication-count" data-communication-count="{{ $type }}" @if(!$activityBadges[$type]) hidden @endif>{{ min($activityBadges[$type], 99) }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
                <a href="{{ route(auth()->check() ? 'account' : 'login') }}" class="p-account"><x-ui.icon name="user" /><span>{{ auth()->check() ? 'Moje konto' : 'Zaloguj się' }}</span></a>
                <a class="p-button p-add" href="{{ route('listings.start') }}"><x-ui.icon name="plus" /> Dodaj ogłoszenie</a>
            </div>
        </div>
        <div class="p-head-nav">
            <div class="p-shell">
                <nav aria-label="Menu główne" class="p-nav-links">
                    <button class="p-mega" type="button" aria-haspopup="dialog" data-catalog-menu="{{ route('catalog.menu') }}"><x-ui.icon name="grid" :size="18" /> Kategorie <span aria-hidden="true">⌄</span></button>
                    <a href="{{ route('search') }}" @if(request()->routeIs('search', 'listing')) aria-current="page" @endif>Ogłoszenia</a>
                    <a href="{{ route('companies.index') }}">Firmy</a>
                    <a href="{{ route('search', ['kategoria'=>'uslugi']) }}">Usługi</a>
                    <a href="{{ route('jobs.index') }}">Zlecenia</a>
                </nav>
                <nav aria-label="Oferta dla firm" class="p-nav-business">
                    <a href="{{ route('monetization.prices') }}">Cennik</a>
                    <a href="{{ route('ads.offer') }}">Reklama</a>
                </nav>
            </div>
        </div>
        <dialog id="portal-catalog-menu" class="catalog-menu-dialog" aria-labelledby="catalog-menu-title">
            <header class="section-head"><h2 id="catalog-menu-title">Kategorie ogłoszeń</h2><button type="button" class="btn secondary" data-menu-close>Zamknij</button></header>
            <div data-menu-content><p role="status">Ładowanie kategorii…</p></div>
            <a href="{{ route('categories') }}">Wszystkie kategorie</a>
        </dialog>
    </header>
    <main id="tresc" tabindex="-1">
        {{ $slot }}
    </main>
    <footer class="p-footer">
        <div class="p-shell">
            <div class="p-footer-grid">
                <div><h2>Warszawa Usługi</h2><p>Lokalny portal ogłoszeń, usług i firm z Warszawy i okolic.</p></div>
                <div><h2>Przeglądaj</h2><a href="{{ route('search') }}">Ogłoszenia</a><a href="{{ route('categories') }}">Kategorie</a><a href="{{ route('catalog.locations') }}">Lokalizacje</a></div>
                <div><h2>Dla firm</h2><a href="{{ route('companies.index') }}">Katalog firm</a><a href="{{ route('jobs.index') }}">Giełda zleceń</a><a href="{{ route('ads.offer') }}">Reklama</a><a href="{{ route('monetization.prices') }}">Cennik</a></div>
                <div><h2>Informacje</h2><a href="{{ route('privacy.center') }}">Centrum prywatności</a><a href="{{ $overview }}/">Porównanie wariantów</a><a href="{{ route('account') }}">Moje konto</a></div>
            </div>
            <p class="p-footer-caption">Podgląd demonstracyjny · Warszawa Usługi</p>
        </div>
    </footer>
    <nav class="p-mobile" aria-label="Nawigacja mobilna">
        <a href="{{ $start }}/" @if(request()->routeIs('home')) aria-current="page" @endif><x-ui.icon name="home" /> Start</a>
        <a href="{{ route('search') }}" @if(request()->routeIs('search', 'listing')) aria-current="page" @endif><x-ui.icon name="search" /> Szukaj</a>
        <a href="{{ route('listings.start') }}"><x-ui.icon name="plus" /> Dodaj</a>
        <a href="{{ route('favorites') }}"><x-ui.icon name="heart" /> Ulubione</a>
        <a href="{{ route(auth()->check() ? 'account' : 'login') }}"><x-ui.icon name="user" /> Konto</a>
    </nav>
</body>
</html>
