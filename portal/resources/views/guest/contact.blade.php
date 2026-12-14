<x-layouts.account title="Kontakt z ogłoszeniodawcą" focus-mode>
    <section class="panel account-panel">
        <h2>{{ $listing->title }}</h2>
        <p>Potwierdź swój adres e-mail, aby wysłać wiadomość. Odpowiedzi przeczytasz w prywatnym wątku portalu.</p>
        <form class="account-form" method="post" action="{{ route('guest.contact.start', $listing->public_id) }}" data-account-form>
            @csrf
            <x-ui.field name="email" label="Prywatny adres e-mail" type="email" autocomplete="email" maxlength="254" required />
            <x-ui.field name="body" label="Wiadomość" type="textarea" minlength="8" maxlength="1500" rows="5" required />
            <div hidden><label>Strona internetowa <input name="website" tabindex="-1" autocomplete="off"></label></div>
            @include('guest.captcha', ['captchaAction' => 'contact'])
            <x-ui.button type="submit">Przejdź do potwierdzenia</x-ui.button>
        </form>
    </section>
</x-layouts.account>
