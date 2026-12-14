<x-layouts.account title="Bezpieczny dostęp do publikacji" focus-mode>
    <section class="panel account-panel">
        <h2>Potwierdź dostęp</h2>
        <p>Potwierdzenie otworzy prywatny widok w tej przeglądarce. Kod znajduje się również w wiadomości.</p>
        <form class="account-form" method="post" action="{{ route('guest.exchange') }}" data-account-form>
            @csrf
            <x-ui.field name="token" label="Kod z wiadomości" type="password" autocomplete="off" required minlength="48" maxlength="48" data-email-token />
            <x-ui.button type="submit">Potwierdź i przejdź dalej</x-ui.button>
        </form>
        <a class="text-link" href="{{ route('guest.index') }}">Zamów nowy link</a>
    </section>
</x-layouts.account>
