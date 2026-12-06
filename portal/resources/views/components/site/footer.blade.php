<footer class="site-footer">
    <div class="wrap footer-grid">
        <div><strong>{{ config('app.name') }}</strong><p>Ogłoszenia, usługi i kategorie z Warszawy i okolic.</p></div>
        <div><h2>Ogłoszenia</h2><a href="{{ route('search') }}">Przeglądaj oferty</a><a href="{{ route('categories') }}">Kategorie</a><a href="{{ route('jobs.index') }}">Giełda zleceń</a><a href="{{ route('monetization.prices') }}">Cennik</a><a href="{{ route('ads.offer') }}">Reklama w portalu</a></div>
        <div><h2>Warszawa</h2><a href="{{ route('home') }}#lokalizacje">Dzielnice i okolice</a><a href="{{ route('companies.index') }}">Katalog firm</a><a href="{{ route('privacy.center') }}">Centrum prywatności</a>
            @if(config('portal.contact_email'))<a href="mailto:{{ config('portal.contact_email') }}">Kontakt</a>@endif
        </div>
    </div>
</footer>
