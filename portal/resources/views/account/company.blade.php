<x-layouts.account title="Dane firmy">
    <section class="panel account-panel">
        <div class="section-head"><h2>Przedsiębiorstwo</h2><span class="status-tag">{{ ['unverified' => 'Niezweryfikowane', 'pending' => 'W weryfikacji', 'verified' => 'Zweryfikowane', 'rejected' => 'Odrzucone'][$company?->verification_status ?? 'unverified'] }}</span></div>
        <form class="account-form" method="post" action="{{ route('account.company.save') }}" data-account-form>
            @csrf
            <x-ui.field name="name" label="Nazwa przedsiębiorstwa" :value="$company?->name ?? ''" autocomplete="organization" required maxlength="160" />
            <div class="input-grid">
                <x-ui.field name="nip" label="NIP" :value="$company?->nip ?? ''" inputmode="numeric" required maxlength="18" />
                <x-ui.field name="regon" label="REGON (opcjonalnie)" :value="$company?->regon ?? ''" inputmode="numeric" maxlength="14" />
            </div>
            <x-ui.field name="address" label="Adres" :value="$company?->address ?? ''" autocomplete="street-address" required maxlength="160" />
            <div class="input-grid">
                <x-ui.field name="postal_code" label="Kod pocztowy" :value="$company?->postal_code ?? ''" autocomplete="postal-code" required maxlength="6" />
                <x-ui.field name="city" label="Miejscowość" :value="$company?->city ?? ''" autocomplete="address-level2" required maxlength="100" />
            </div>
            <x-ui.field name="contact_name" label="Osoba kontaktowa" :value="$company?->contact_name ?? ''" required maxlength="120" />
            <div class="input-grid">
                <x-ui.field name="contact_email" label="Firmowy adres e-mail" :value="$company?->contact_email ?? ''" type="email" required maxlength="254" />
                <x-ui.field name="contact_phone" label="Firmowy telefon (opcjonalnie)" :value="$company?->contact_phone ?? ''" type="tel" maxlength="16" />
            </div>
            <x-ui.button type="submit">Zapisz dane firmy</x-ui.button>
        </form>
    </section>
    @if($company)
        <section class="panel account-panel">
            <h2>Logo firmy</h2>
            @if($company->logo_key)<img class="profile-avatar" src="{{ route('account.logo') }}" width="84" height="84" alt="Logo Twojej firmy">@endif
            <form class="account-form" method="post" action="{{ route('account.logo.save') }}" enctype="multipart/form-data" data-account-form>
                @csrf
                <x-ui.field name="image" label="Logo JPG, PNG lub WebP" type="file" accept="image/jpeg,image/png,image/webp" required />
                <x-ui.button type="submit">Prześlij logo</x-ui.button>
            </form>
        </section>
    @endif
</x-layouts.account>
