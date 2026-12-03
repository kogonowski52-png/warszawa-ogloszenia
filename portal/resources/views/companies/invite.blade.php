<x-layouts.public title="Zaproszenie firmowe" noindex>
    <div class="wrap page">
        <section class="panel company-panel company-detail"><h1>Zaproszenie firmowe</h1>
            @auth
                <x-ui.form-feedback />
                <form method="post" action="{{ route('companies.invite.accept',$invite) }}">@csrf
                    <input type="hidden" name="token" data-email-token>
                    <p class="meta">Akceptacja wymaga konta, na którego adres wysłano zaproszenie.</p>
                    <x-ui.button type="submit">Przyjmij zaproszenie</x-ui.button>
                </form>
            @else<p>Zaloguj się na konto wskazane w zaproszeniu, a następnie ponownie otwórz link z e-maila.</p>
                <x-ui.button :href="route('login')">Zaloguj się</x-ui.button>
            @endauth
        </section>
    </div>
</x-layouts.public>
