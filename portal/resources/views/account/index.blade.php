<x-layouts.account title="Moje konto">
    <section class="panel account-panel">
        <p class="meta">{{ $user->account_type === 'company' ? 'Konto firmowe' : 'Konto prywatne' }}</p>
        <h2>Cześć, {{ $user->name }}</h2>
        <p class="meta">{{ $user->email }}</p>
        <dl class="stats account-stats">
            <div><dt>Publiczne ogłoszenia</dt><dd>{{ $listingCount }}</dd></div>
            <div><dt>Aktywne sesje</dt><dd>{{ $sessionsCount }}</dd></div>
        </dl>
        <div class="admin-links"><x-ui.button :href="route('listings.start')">Dodaj ogłoszenie</x-ui.button><x-ui.button :href="route('account.profile')" secondary>Edytuj profil</x-ui.button><x-ui.button :href="route('security.index')" secondary>Zarządzaj bezpieczeństwem</x-ui.button></div>
    </section>
</x-layouts.account>
