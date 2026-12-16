@props(['title'])
@php
$navigation = app(\App\Modules\Administration\AdminNavigation::class);
$groups = $navigation->for(auth()->user());
$dashboard = auth()->user()->can('portal-admin') ? 'admin.home' : 'admin.cms.index';
@endphp
<!doctype html>
<html lang="pl">
<head>
    <x-layouts.head :title="$title" private />
    @vite('resources/css/admin.css')
</head>
<body class="admin-body portal-premium">
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <div class="admin-shell">
        <aside class="admin-side">
            <a class="admin-brand" href="{{ route($dashboard) }}" aria-label="Pulpit administracji">
                <img src="{{ asset(\App\Modules\Core\Appearance::logo(dark: true)) }}" alt="{{ $installation->name }}" width="167" height="46">
            </a>
            <p class="admin-caption">{{ config('portal.demo') ? 'Administracja · podgląd demonstracyjny' : 'Centrum administracji' }}</p>
            <details class="admin-menu-disclosure" data-admin-disclosure open>
                <summary>Menu administracji</summary>
            <nav aria-label="Panel administracyjny" class="admin-nav-groups">
                @foreach($groups as $section => $entries)
                    @php($open = $section === 'Przegląd' || collect($entries)->contains(fn ($entry) => $navigation->active($entry, request())))
                    <details @if($open) open @endif>
                        <summary>{{ $section }}</summary>
                        @foreach($entries as $entry)
                            <a href="{{ route($entry['route'], $entry['parameters']) }}" @if($navigation->active($entry, request())) aria-current="page" @endif>
                                <x-ui.icon :name="$entry['icon']" :size="17" /> {{ $entry['label'] }}
                            </a>
                        @endforeach
                    </details>
                @endforeach
            </nav>
            </details>
            <a class="admin-return" href="{{ rtrim(route('home'), '/') }}/">Przejdź do portalu <x-ui.icon name="arrow" /></a>
            <form method="post" action="{{ route('logout') }}">@csrf <x-ui.button type="submit" secondary>Wyloguj się</x-ui.button></form>
        </aside>
        <main class="admin-main" id="tresc" tabindex="-1">
            <div class="admin-topbar">
                <nav aria-label="Ścieżka w administracji">
                    <a href="{{ route($dashboard) }}">Administracja</a>
                    @unless(request()->routeIs($dashboard)) <span aria-hidden="true">/</span> <span aria-current="page">{{ $title }}</span> @endunless
                </nav>
                @can('portal-admin')
                <form role="search" class="admin-global-search" method="post" action="{{ route('admin.lookup.submit') }}">
                    @csrf
                    <label class="sr-only" for="admin-lookup">Wyszukaj w administracji</label>
                    <input id="admin-lookup" type="search" name="q" minlength="3" maxlength="80" required placeholder="Szukaj w administracji">
                    <button class="btn secondary" type="submit" aria-label="Uruchom wyszukiwanie administracyjne"><x-ui.icon name="search" :size="17" /></button>
                </form>
                @endcan
            </div>
            <header><span>{{ $installation->name }}</span><h1>{{ $title }}</h1></header>
            <x-ui.form-feedback />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
