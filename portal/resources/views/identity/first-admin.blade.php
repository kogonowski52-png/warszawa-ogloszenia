<x-identity.shell title="Pierwszy administrator" intro="Utwórz konto przy użyciu sekretu instalacyjnego. Następnie skonfigurujesz kod 2FA i potwierdzisz adres e-mail.">
    <form class="account-form" method="post" action="{{ route('installation.begin') }}" data-account-form>
        @csrf
        <x-ui.field name="secret" label="Jednorazowy sekret instalacyjny" type="password" autocomplete="off" required minlength="32" maxlength="128" />
        <x-ui.field name="name" label="Nazwa wyświetlana" required maxlength="120" />
        <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="email" required maxlength="254" />
        <x-identity.password />
        <x-ui.button type="submit">Przejdź do konfiguracji 2FA</x-ui.button>
    </form>
</x-identity.shell>
