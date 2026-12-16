<x-identity.shell title="Utwórz konto" intro="Wybierz konto prywatne lub firmowe.">
    <form class="account-form" method="post" action="{{ route('register.submit') }}" data-account-form>
        @csrf
        @php($legalDocuments = \App\Modules\Cms\CmsLegal::account())
        @if(collect($legalDocuments)->contains(fn ($row)=>!empty($row['managed'])))
            <input type="hidden" name="document_proof" value="{{ \App\Modules\Cms\CmsLegal::proof($legalDocuments) }}">
        @endif
        <fieldset><legend>Rodzaj konta</legend><div class="choice-grid">
            <label><input type="radio" name="account_type" value="private" @checked(old('account_type', 'private') === 'private') required> Konto prywatne</label>
            <label><input type="radio" name="account_type" value="company" @checked(old('account_type') === 'company')> Konto firmowe</label>
        </div></fieldset>
        <x-ui.field name="name" label="Imię lub nazwa wyświetlana" :value="$google['name'] ?? ''" autocomplete="nickname" required maxlength="120" />
        @if($google)
            <p class="meta">Potwierdzony adres Google <strong>{{ $google['email'] }}</strong></p>
        @else
            <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="email" required maxlength="254" />
            <x-identity.password />
        @endif
        <x-ui.field name="phone" label="Telefon (opcjonalnie)" type="tel" autocomplete="tel" hint="Wpisz cyfry, opcjonalnie z numerem kierunkowym +48." maxlength="16" />
        <div hidden><label for="website">Strona internetowa</label><input id="website" name="website" type="text" autocomplete="off" tabindex="-1"></div>
        <fieldset class="check-list"><legend>Warunki korzystania</legend>
            <label><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> <span>Akceptuję <a href="{{ $legalDocuments['terms']['url'] }}">regulamin</a>.</span></label>
            <label><input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))> <span>Zapoznałem się z <a href="{{ $legalDocuments['privacy']['url'] }}">polityką prywatności</a>.</span></label>
        </fieldset>
        <fieldset class="check-list"><legend>Zgody dobrowolne</legend>
            <label><input type="checkbox" name="marketing_email" value="1" @checked(old('marketing_email'))> Chcę otrzymywać informacje marketingowe e-mailem.</label>
            <label><input type="checkbox" name="marketing_phone" value="1" @checked(old('marketing_phone'))> Chcę otrzymywać informacje marketingowe telefonicznie, jeśli podam numer.</label>
        </fieldset>
        <x-ui.button type="submit">Utwórz konto</x-ui.button>
    </form>
    <p class="form-links"><a href="{{ route('login') }}">Mam już konto</a></p>
</x-identity.shell>
