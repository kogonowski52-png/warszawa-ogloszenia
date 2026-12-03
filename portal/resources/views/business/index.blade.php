<x-layouts.account title="Panel biznesowy" focus-mode>
    <section class="panel account-panel company-dashboard"><h2>Moje firmy</h2>
        @forelse($sites as $site)
            <article class="company-review-row"><h3><a href="{{ route('business.dashboard',$site->public_id) }}">{{ $site->name }}</a></h3>
                <p class="meta">{{ $site->owner_id === auth()->id() ? 'Właściciel' : 'Członek zespołu' }} · {{ ['draft'=>'Szkic','published'=>'Opublikowana','suspended'=>'Zawieszona'][$site->state] }}</p></article>
        @empty<p class="meta">Tutaj pojawią się wizytówki i firmy, do których otrzymasz dostęp.</p>@endforelse
    </section>
    @if(auth()->user()->account_type==='company')
        <section class="panel account-panel company-form"><h2>Utwórz wizytówkę firmy</h2>
            <form class="account-form" method="post" action="{{ route('business.start') }}">@csrf
                @if($registration)
                    <p>Wizytówkę połączymy z danymi rejestrowymi firmy <strong>{{ $registration->name }}</strong>.</p>
                @else
                    <x-ui.field name="name" label="Nazwa firmy" required maxlength="160" />
                    <div class="company-form-grid">
                        <x-ui.field name="nip" label="NIP" required maxlength="18" inputmode="numeric" />
                        <x-ui.field name="regon" label="REGON" maxlength="14" inputmode="numeric" />
                        <x-ui.field name="address" label="Adres rejestrowy" required maxlength="160" />
                        <x-ui.field name="postal_code" label="Kod pocztowy" placeholder="00-000" required maxlength="6" />
                        <x-ui.field name="city" label="Miejscowość rejestrowa" required maxlength="100" />
                        <x-ui.field name="contact_name" label="Osoba do kontaktu administracyjnego" required maxlength="120" />
                        <x-ui.field name="contact_email" type="email" label="Adres e-mail do kontaktu administracyjnego" required maxlength="254" />
                        <x-ui.field name="contact_phone" type="tel" label="Telefon administracyjny" maxlength="16" />
                    </div>
                    <p class="meta">Adres rejestrowy i dane administracyjne pozostają w prywatnym koncie. Publiczny kontakt ustawisz w wizytówce.</p>
                @endif
                <x-ui.button type="submit">Rozpocznij konfigurację</x-ui.button>
            </form>
        </section>
    @endif
    <a class="text-link" href="{{ route('companies.index') }}">Szukaj istniejącej firmy w katalogu</a>
</x-layouts.account>
