@props(['title'])
<x-layouts.public :title="$title">
    <div class="wrap page">
        <x-ui.breadcrumb :label="$title" />
        <h1>{{ $title }}</h1>
        <div class="account-layout">
            <aside class="panel account-side">
                <nav aria-label="Moje konto">
                    @foreach(['account' => 'Pulpit', 'account.profile' => 'Mój profil', 'account.preferences' => 'Prywatność i powiadomienia', 'security.index' => 'Bezpieczeństwo'] as $name => $label)
                        <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @if(auth()->user()->account_type === 'company')
                        <a href="{{ route('account.company') }}" @if(request()->routeIs('account.company')) aria-current="page" @endif>Dane firmy</a>
                    @endif
                    @can('portal-admin')<a href="{{ route('admin.home') }}">Administracja</a>@endcan
                </nav>
                <form method="post" action="{{ route('logout') }}">@csrf <x-ui.button type="submit" secondary>Wyloguj się</x-ui.button></form>
            </aside>
            <div class="account-content"><x-ui.form-feedback />{{ $slot }}</div>
        </div>
    </div>
</x-layouts.public>
