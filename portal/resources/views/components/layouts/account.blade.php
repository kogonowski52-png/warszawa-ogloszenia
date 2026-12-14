@props(['title', 'focusMode' => false])
<x-layouts.public :title="$title">
    <div class="wrap page premium-account-page">
        <x-ui.breadcrumb :label="$title" />
        <div class="account-page-head"><h1>{{ $title }}</h1></div>
        <div @class(['account-layout', 'account-focus' => $focusMode])>
            @if(auth()->check() && ! request()->routeIs('guest.*'))
            <aside class="panel account-side">
                <nav aria-label="Moje konto">
                    @foreach(['account' => 'Pulpit', 'account.profile' => 'Mój profil', 'account.preferences' => 'Prywatność i powiadomienia', 'security.index' => 'Bezpieczeństwo'] as $name => $label)
                        <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('messages.index') }}" @if(request()->routeIs('messages.*')) aria-current="page" @endif>Wiadomości</a>
                    <a href="{{ route('notifications.index') }}" @if(request()->routeIs('notifications.index')) aria-current="page" @endif>Powiadomienia</a>
                    <a href="{{ route('notifications.preferences') }}" @if(request()->routeIs('notifications.preferences')) aria-current="page" @endif>Ustawienia powiadomień</a>
                    <a href="{{ route('listings.mine') }}" @if(request()->routeIs('listings.*')) aria-current="page" @endif>Moje ogłoszenia</a>
                    <a href="{{ route('jobs.mine') }}" @if(request()->routeIs('jobs.mine','jobs.customer','jobs.compare')) aria-current="page" @endif>Moje zlecenia</a>
                    <a href="{{ route('finance.orders') }}" @if(request()->routeIs('finance.*')) aria-current="page" @endif>Zakupy i rozliczenia</a>
                    <a href="{{ route('monetization.wallet') }}" @if(request()->routeIs('monetization.wallet')) aria-current="page" @endif>Pakiety i promocje</a>
                    <a href="{{ route('ads.index') }}" @if(request()->routeIs('ads.*')) aria-current="page" @endif>Kampanie reklamowe</a>
                    <a href="{{ route('favorites') }}">Ulubione</a>
                    <a href="{{ route('search.saved') }}" @if(request()->routeIs('search.saved')) aria-current="page" @endif>Zapisane wyszukiwania</a>
                    <a href="{{ route('reports.mine') }}" @if(request()->routeIs('reports.mine')) aria-current="page" @endif>Moje zgłoszenia</a>
                    @if(auth()->user()->account_type === 'company')
                        <a href="{{ route('account.company') }}" @if(request()->routeIs('account.company')) aria-current="page" @endif>Dane firmy</a>
                    @endif
                    <a href="{{ route('business.index') }}" @if(request()->routeIs('business.*')) aria-current="page" @endif>Panel biznesowy</a>
                    <a href="{{ route('companies.favorites') }}">Obserwowane firmy</a>
                    <a href="{{ route('companies.myCases') }}">Sprawy firmowe</a>
                    @can('portal-admin')<a href="{{ route('admin.home') }}">Administracja</a>@endcan
                </nav>
                <form method="post" action="{{ route('logout') }}">@csrf <x-ui.button type="submit" secondary>Wyloguj się</x-ui.button></form>
            </aside>
            @endif
            <div class="account-content"><x-ui.form-feedback />{{ $slot }}</div>
        </div>
    </div>
</x-layouts.public>
