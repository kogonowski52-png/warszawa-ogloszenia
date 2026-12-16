<x-layouts.public title="Newsletter" noindex>
<div class="wrap cms-page"><x-ui.breadcrumb label="Newsletter" :parents="['Aktualności'=>route('cms.index','aktualnosci')]" />
    <header class="cms-masthead"><div><h1>Newsletter</h1><p>Otrzymuj wiadomości redakcji na tematy i z okolic, które wybierzesz.</p></div></header>
    <section class="panel cms-form"><x-ui.form-feedback />
        @if($subscription?->unsubscribed_at)<h2>Zapis został wycofany</h2><p>Kolejne wydania nie zostaną wysłane na ten adres.</p>@endif
        @if($subscription && !$subscription->unsubscribed_at)
            <h2>Preferencje</h2>
            <form method="post" class="cms-form" action="{{ route('cms.newsletter.preferences') }}">@csrf
                @include('cms.newsletter-preferences')
                <div class="cms-admin-actions"><x-ui.button type="submit" name="intent" value="preferences">Zapisz preferencje</x-ui.button>
                    <x-ui.button type="submit" secondary name="intent" value="unsubscribe">Zrezygnuj z newslettera</x-ui.button></div>
            </form>
        @else
            <h2>Zapisz się</h2>
            <form method="post" action="{{ route('cms.newsletter.subscribe') }}" class="cms-form">@csrf
                <label>Adres e-mail<input name="email" type="email" autocomplete="email" maxlength="254" required></label>
                <div class="sr-only" aria-hidden="true"><label>Witryna<input name="website" tabindex="-1" autocomplete="off"></label></div>
                @include('cms.newsletter-preferences')
                <label><span><input type="checkbox" name="consent" value="1" required> Chcę otrzymywać newsletter redakcji zgodnie z <a class="text-link" href="{{ route('privacy.center') }}">informacją o prywatności</a>.</span></label>
                <p class="meta">Zapis wymaga potwierdzenia pocztą. W każdej wiadomości znajdziesz link do rezygnacji.</p>
                <x-ui.button type="submit">Zapisz się do newslettera</x-ui.button>
            </form>
        @endif
    </section>
</div>
</x-layouts.public>
