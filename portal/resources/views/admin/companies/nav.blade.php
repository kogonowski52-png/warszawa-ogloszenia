<nav class="catalog-pills" aria-label="Administracja katalogu firm">
    @can('companies.moderate')
        <a href="{{ route('admin.companies.index') }}" @if(request()->routeIs('admin.companies.index', 'admin.companies.show')) aria-current="page" @endif>Wizytówki</a>
        <a href="{{ route('admin.companies.reviews') }}" @if(request()->routeIs('admin.companies.reviews', 'admin.companies.review')) aria-current="page" @endif>Opinie</a>
        <a href="{{ route('admin.companies.cases', 'profile_report') }}">Zgłoszenia wizytówek</a>
        <a href="{{ route('admin.companies.cases', 'review_report') }}">Zgłoszenia opinii</a>
        <a href="{{ route('admin.companies.cases', 'review_appeal') }}">Odwołania</a>
    @endcan
    @can('companies.verify')
        <a href="{{ route('admin.companies.cases', 'verify') }}">Weryfikacja</a>
        <a href="{{ route('admin.companies.cases', 'ownership') }}">Własność</a>
    @endcan
    @can('companies.manage')
        <a href="{{ route('admin.companies.settings') }}" @if(request()->routeIs('admin.companies.settings')) aria-current="page" @endif>Konfiguracja</a>
        <a href="{{ route('admin.companies.report') }}" @if(request()->routeIs('admin.companies.report')) aria-current="page" @endif>Raport</a>
    @endcan
</nav>
