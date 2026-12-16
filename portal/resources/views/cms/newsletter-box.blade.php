@if(!empty(\App\Modules\Cms\Cms::settings()['newsletter']))
    <section class="cms-newsletter-bar">
        <div><h2>{{ $newsletterHeading ?? 'Newsletter redakcji' }}</h2><p>Wybierz tematy i okolicę, z których chcesz otrzymywać wiadomości.</p></div>
        <a class="btn secondary" href="{{ route('cms.newsletter.form') }}">Zapisz się <x-ui.icon name="arrow" :size="17" /></a>
    </section>
@endif
