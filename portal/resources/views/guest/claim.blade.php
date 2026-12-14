<x-layouts.account title="Przypisz publikacje do konta" focus-mode>
    <section class="panel account-panel">
        <h2>Potwierdź przeniesienie</h2>
        <p>Potwierdzone publikacje, zamówienia i uprawnienia będą dostępne na aktualnym koncie. Dotychczasowe linki gościa wygasną.</p>
        <dl class="stats">
            <div><dt>Ogłoszenia</dt><dd>{{ $listings }}</dd></div>
            <div><dt>Zlecenia</dt><dd>{{ $jobs }}</dd></div>
        </dl>
        <form class="account-form" method="post" action="{{ route('guest.claim.apply') }}" data-account-form>
            @csrf
            <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Przypisz publikacje do tego konta.</label>
            <x-ui.button type="submit">Przenieś do konta</x-ui.button>
        </form>
    </section>
</x-layouts.account>
