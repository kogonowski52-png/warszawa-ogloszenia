<x-ui.field name="email" label="Prywatny adres e-mail" type="email" autocomplete="email" required maxlength="254"
    hint="Wyślemy jednorazowy link do potwierdzenia adresu i zarządzania publikacją." />
<div hidden><label>Strona internetowa <input name="website" tabindex="-1" autocomplete="off"></label></div>
@include('guest.captcha', ['captchaAction' => 'publication'])
<label class="operation-confirm">
    <input type="checkbox" name="terms" value="{{ \App\Modules\GuestPublications\GuestSettings::TERMS }}" required>
    <span>Akceptuję <a class="text-link" href="{{ route('guest.terms') }}" target="_blank" rel="noopener">regulamin publikacji bez konta</a>.</span>
</label>
