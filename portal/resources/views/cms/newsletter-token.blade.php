<x-layouts.public title="Potwierdzenie newslettera" noindex>
    <div class="wrap cms-page"><section class="panel cms-form">
        <h1>Potwierdzenie newslettera</h1>
        <p>Potwierdź operację wskazaną w wiadomości, aby zmienić ustawienia subskrypcji.</p>
        <form class="cms-form" method="post" action="{{ route('cms.newsletter.exchange') }}">@csrf
            <label>Kod z wiadomości<input name="token" data-email-token maxlength="48" autocomplete="off" required></label>
            <x-ui.button type="submit">Potwierdź operację</x-ui.button>
        </form>
    </section></div>
</x-layouts.public>
