@if(\App\Modules\GuestPublications\GuestSettings::get()['captcha'] && \App\Modules\GuestPublications\GuestCaptcha::configured())
    @php(request()->attributes->set('guest.captcha', true))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <div class="cf-turnstile" data-sitekey="{{ config('guest-publications.turnstile_site_key') }}" data-action="{{ $captchaAction }}"></div>
@endif
