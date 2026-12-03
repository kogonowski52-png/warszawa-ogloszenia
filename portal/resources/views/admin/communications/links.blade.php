<nav class="catalog-admin-links" aria-label="Zarządzanie komunikacją">
    @can('communications.monitor')<a class="btn secondary" href="{{ route('admin.communications.index') }}">Kolejka i statystyki</a>@endcan
    @can('messages.moderate')<a class="btn secondary" href="{{ route('admin.communications.reports') }}">Zgłoszenia</a>@endcan
    @can('communications.configure')<a class="btn secondary" href="{{ route('admin.communications.settings') }}">Limity i szablony</a>@endcan
    @can('communications.announce')<a class="btn secondary" href="{{ route('admin.communications.announcements') }}">Komunikaty</a>@endcan
</nav>
