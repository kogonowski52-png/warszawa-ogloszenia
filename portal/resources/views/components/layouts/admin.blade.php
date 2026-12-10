@props(['title'])
<!doctype html>
<html lang="pl">
<head><x-layouts.head :title="$title" private /></head>
<body class="admin-body portal-premium">
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <div class="admin-shell">
        <aside class="admin-side">
            <img src="{{ asset(\App\Modules\Core\Appearance::logo(dark: true)) }}" alt="{{ config('app.name') }}" width="167" height="46">
            <p class="admin-caption">{{ config('portal.demo') ? 'Administracja · podgląd demonstracyjny' : 'Administracja' }}</p>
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
                @can('catalog.categories')<a href="{{ route('admin.catalog.tree',['surface'=>'category']) }}" @if(request()->routeIs('admin.catalog.tree') && request()->route('surface')==='category') aria-current="page" @endif><x-ui.icon name="grid" /> Kategorie</a>@endcan
                @can('catalog.attributes')<a href="{{ route('admin.catalog.attributes') }}" @if(request()->routeIs('admin.catalog.attributes','admin.catalog.dictionaries')) aria-current="page" @endif><x-ui.icon name="sliders" /> Atrybuty i filtry</a>@endcan
                @can('catalog.locations')<a href="{{ route('admin.catalog.tree',['surface'=>'location']) }}" @if(request()->routeIs('admin.catalog.tree') && request()->route('surface')==='location') aria-current="page" @endif><x-ui.icon name="pin" /> Lokalizacje</a>@endcan
                @can('search.reports')<a href="{{ route('admin.search') }}" @if(request()->routeIs('admin.search')) aria-current="page" @endif><x-ui.icon name="search" /> Raporty wyszukiwania</a>@endcan
                @canany(['requests.moderate','requests.configure','requests.credits'])
                <a href="{{ route(auth()->user()->can('requests.moderate') ? 'jobs.admin.index' : (auth()->user()->can('requests.configure') ? 'jobs.admin.settings' : 'jobs.admin.credits')) }}" @if(request()->routeIs('jobs.admin.*')) aria-current="page" @endif><x-ui.icon name="briefcase" /> Giełda zleceń</a>
                @endcanany
                @can('companies.moderate')<a href="{{ route('admin.companies.index') }}" @if(request()->routeIs('admin.companies.*')) aria-current="page" @endif><x-ui.icon name="grid" /> Katalog firm</a>@endcan
                @can('communications.monitor')<a href="{{ route('admin.communications.index') }}" @if(request()->routeIs('admin.communications.index')) aria-current="page" @endif><x-ui.icon name="chat" /> Centrum komunikacji</a>@endcan
                @can('messages.moderate')<a href="{{ route('admin.communications.reports') }}" @if(request()->routeIs('admin.communications.reports','admin.communications.evidence')) aria-current="page" @endif><x-ui.icon name="shield" /> Moderacja komunikacji</a>@endcan
                @can('communications.configure')<a href="{{ route('admin.communications.settings') }}" @if(request()->routeIs('admin.communications.settings')) aria-current="page" @endif><x-ui.icon name="sliders" /> Ustawienia komunikacji</a>@endcan
                @can('communications.announce')<a href="{{ route('admin.communications.announcements') }}" @if(request()->routeIs('admin.communications.announcements')) aria-current="page" @endif><x-ui.icon name="bell" /> Komunikaty portalu</a>@endcan
                @if(auth()->user()->can('admin.queue') || auth()->user()->can('admin.audit'))<p>Operacje</p>@endif
                @can('finance.orders')<a href="{{ route('admin.finance.dashboard') }}" @if(request()->routeIs('admin.finance.*')) aria-current="page" @endif><x-ui.icon name="list" /> Finanse</a>@endcan
                @canany(['monetization.reports','monetization.promotions','monetization.entitlements','monetization.settings','monetization.rebuild'])
                    @php($monTab = collect(\App\Modules\Monetization\MonetizationAdmin::TABS)->search(fn ($ability) => auth()->user()->can('monetization.'.$ability)))
                    <a href="{{ route('admin.monetization.index',$monTab) }}" @if(request()->routeIs('admin.monetization.*')) aria-current="page" @endif><x-ui.icon name="list" /> Monetyzacja</a>
                @endcanany
                @canany(['advertising.inventory','advertising.moderate','advertising.prices','advertising.reports'])
                    <a href="{{ route('admin.ads.index') }}" @if(request()->routeIs('admin.ads.*')) aria-current="page" @endif><x-ui.icon name="list" /> Reklamy</a>
                @endcanany
                @canany(['adsense.configure','adsense.moderate','adsense.reports'])
                    <a href="{{ route('admin.adsense.index') }}" @if(request()->routeIs('admin.adsense.*')) aria-current="page" @endif><x-ui.icon name="list" /> AdSense i CMP</a>
                @endcanany
                @can('admin.queue')<a href="{{ route('admin.queues') }}" @if(request()->routeIs('admin.queues')) aria-current="page" @endif><x-ui.icon name="list" /> Kolejka zadań</a>@endcan
                @can('admin.audit')<a href="{{ route('admin.audit') }}" @if(request()->routeIs('admin.audit')) aria-current="page" @endif><x-ui.icon name="clock" /> Dziennik audytu</a>@endcan
                @can('admin.settings')<p>Konfiguracja</p>
                <a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif><x-ui.icon name="sliders" /> Ustawienia systemu</a>
                <a href="{{ route('admin.appearance') }}" @if(request()->routeIs('admin.appearance')) aria-current="page" @endif><x-ui.icon name="image" /> Wygląd portalu</a>@endcan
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
