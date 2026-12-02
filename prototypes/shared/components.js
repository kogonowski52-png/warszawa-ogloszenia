(() => {
  const { categories, districts, surroundings, listings, companies, services, jobs, guides } = window.WarszawaData;
  const icon = window.wuIcon;
  const money = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN', maximumFractionDigits: 0, useGrouping: 'always' });
  const calendar = new Intl.DateTimeFormat('pl-PL', { year: 'numeric', month: 'long', day: 'numeric', timeZone: 'Europe/Warsaw' });

  function listUrl(params = {}) {
    const query = new URLSearchParams(Object.entries(params).filter(([, value]) => value));
    return `lista.html${query.size ? '?' + query.toString() : ''}`;
  }

  function detailUrl(id) {
    return `ogloszenie.html?id=${encodeURIComponent(id)}`;
  }

  function image(name, alt, { eager = false, className = '' } = {}) {
    return `<img class="${className}" src="../shared/images/${name}.webp" width="600" height="400" alt="${alt}"
      ${eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async">`;
  }

  function locationOptions() {
    return `<option value="">Warszawa i okolice</option>
      <optgroup label="Warszawa">${districts.map(name => `<option>${name}</option>`).join('')}</optgroup>
      <optgroup label="Okolice">${surroundings.map(name => `<option>${name}</option>`).join('')}</optgroup>`;
  }

  function searchForm({ compact = false } = {}) {
    return `<form class="search-form${compact ? ' search-compact' : ''}" action="lista.html" method="get" role="search" aria-label="Wyszukaj ogłoszenia">
      <label class="search-term">${icon('search', 20)}<span class="sr-only">Szukana fraza</span>
        <input type="search" name="q" placeholder="Czego szukasz?" maxlength="100">
      </label>
      <label class="search-location">${icon('map-pin', 19)}<span class="sr-only">Lokalizacja</span>
        <select name="lokalizacja">${locationOptions()}</select>${icon('chevron', 14)}
      </label>
      <button class="btn btn-primary" type="submit">Szukaj${icon('arrow', 19)}</button>
    </form>`;
  }

  function header(page) {
    return `<div class="preview-strip">
      <div class="shell preview-inner"><a href="../index.html">Projekty graficzne</a><span>Prototyp · dane demonstracyjne</span></div>
    </div>
    <header class="site-header">
      <div class="shell header-main">
        <a class="brand" href="index.html" aria-label="Warszawa Usługi — strona główna"><img src="logo.svg" width="204" height="46" alt=""></a>
        <nav class="primary-links" aria-label="Główna">
          <a href="lista.html" ${page === 'list' ? 'aria-current="page"' : ''}>Ogłoszenia</a>
          <a href="index.html#firmy">Firmy</a><a href="index.html#zlecenia">Zlecenia</a>
          <a href="index.html#poradniki">Poradniki</a>
        </nav>
        <div class="header-actions">
          <a class="icon-button" href="${listUrl({ obserwowane: '1' })}" aria-label="Obserwowane ogłoszenia">${icon('heart', 22)}</a>
          <button class="icon-button account-button" type="button" data-dialog="account" aria-label="Moje konto">${icon('user', 22)}</button>
          <button class="btn btn-primary header-add" type="button" data-dialog="add">${icon('plus', 19)}<span>Dodaj ogłoszenie</span></button>
        </div>
      </div>
      <nav class="category-nav" aria-label="Kategorie">
        <div class="shell category-nav-inner">
          <a class="all-categories" href="index.html#kategorie">${icon('grid', 17)} Wszystkie kategorie</a>
          ${categories.slice(0, 7).map(category =>
            `<a href="${listUrl({ kategoria: category.id })}">${category.name}</a>`).join('')}
        </div>
      </nav>
    </header>`;
  }

  function mobileNav(page, favorites) {
    return `<nav class="mobile-nav" aria-label="Nawigacja mobilna">
      <a href="index.html" ${page === 'home' ? 'aria-current="page"' : ''}>${icon('home', 21)}Start</a>
      <a href="lista.html" ${page === 'list' && !favorites ? 'aria-current="page"' : ''}>${icon('search', 21)}Szukaj</a>
      <a href="${listUrl({ obserwowane: '1' })}" ${favorites ? 'aria-current="page"' : ''}>${icon('heart', 21)}Obserwowane</a>
      <button type="button" data-dialog="add">${icon('plus', 21)}Dodaj</button>
    </nav>`;
  }

  function sectionHead(title, link = '', id = '') {
    return `<div class="section-head"><h2${id ? ` id="${id}"` : ''}>${title}</h2>${link}</div>`;
  }

  function linkArrow(href, label) {
    return `<a class="text-link" href="${href}">${label}${icon('arrow', 18)}</a>`;
  }

  function categoryTiles() {
    return `<div class="category-tiles">
      ${categories.slice(0, 8).map(category => `<a class="category-tile" href="${listUrl({ kategoria: category.id })}">
        <span class="category-icon">${icon(category.icon, 27)}</span><span>${category.name}</span>
      </a>`).join('')}
    </div>`;
  }

  function categoryRail({ title = 'Kategorie', promotional = false } = {}) {
    return `<div class="category-rail">
      <h2>${title}</h2>
      <ul>${categories.slice(0, promotional ? 7 : categories.length).map(category => `<li>
        <a href="${listUrl({ kategoria: category.id })}">${icon(category.icon, 20)}<span>${category.name}</span>${icon('arrow-up', 14)}</a>
      </li>`).join('')}</ul>
      ${linkArrow('lista.html', 'Wszystkie ogłoszenia')}
    </div>`;
  }

  function formattedPrice(listing) {
    return `${listing.from ? 'od ' : ''}${money.format(listing.price)}${listing.unit ? ` <small>${listing.unit}</small>` : ''}`;
  }

  function favoriteButton(listing, textLabel = false) {
    return `<button class="${textLabel ? 'btn btn-secondary' : 'icon-button'} favorite-button" type="button" data-favorite="${listing.id}"
      aria-label="Obserwuj: ${listing.title}" aria-pressed="false">${icon('heart', 20)}${textLabel ? '<span>Obserwuj</span>' : ''}</button>`;
  }

  function listingCard(listing, showPromotion = true) {
    const category = categories.find(item => item.id === listing.category);
    return `<article class="listing-card">
      <div class="listing-media">
        <a href="${detailUrl(listing.id)}" tabindex="-1" aria-hidden="true">${image(listing.image, '')}</a>
        ${showPromotion && listing.promoted ? '<span class="promotion-label">Promowane</span>' : ''}
        ${favoriteButton(listing)}
      </div>
      <div class="listing-content">
        <p class="listing-category">${category.name}</p>
        <h3><a href="${detailUrl(listing.id)}">${listing.title}</a></h3>
        <p class="price">${formattedPrice(listing)}</p>
        <p class="listing-location">${icon('map-pin', 15)} ${listing.location}</p>
      </div>
    </article>`;
  }

  function featured(limit = 4) {
    return `<section class="section" id="promowane">
      ${sectionHead('Ogłoszenia promowane', linkArrow(listUrl({ sortuj: 'promowane' }), 'Zobacz ogłoszenia'))}
      <div class="listings-grid featured-grid">${listings.filter(listing => listing.promoted).slice(0, limit).map(listing => listingCard(listing)).join('')}</div>
    </section>`;
  }

  function recent(style = 'cards') {
    const newest = listings.toSorted((first, second) => second.date.localeCompare(first.date)).slice(0, 4);
    return `<section class="section" id="najnowsze">
      ${sectionHead('Najnowsze ogłoszenia', linkArrow('lista.html', 'Wszystkie ogłoszenia'))}
      ${style === 'rows'
        ? `<div class="recent-rows">${newest.map(listing => `<a href="${detailUrl(listing.id)}" class="recent-row">
          ${image(listing.image, '')}<span><strong>${listing.title}</strong><small>${listing.location} · ${calendar.format(new Date(listing.date))}</small></span>
          <span class="price">${formattedPrice(listing)}</span>${icon('arrow-up', 19)}</a>`).join('')}</div>`
        : `<div class="listings-grid">${newest.map(listing => listingCard(listing, false)).join('')}</div>`}
    </section>`;
  }

  function advertisement(placement) {
    if (placement === 'display') {
      return `<aside class="ad ad-display" aria-label="Reklama demonstracyjna"><span class="ad-label">Reklama</span>
        <div class="ad-display-content"><strong>Warszawa<br> kupuje lokalnie.</strong>
        <p>Pokaż swoją firmę klientom w okolicy.</p>
        <button class="btn" type="button" data-dialog="ads">Sprawdź reklamę ${icon('arrow-up', 17)}</button></div>
      </aside>`;
    }
    return `<aside class="ad ad-wide" aria-label="Reklama demonstracyjna">
      <div><span class="ad-label">Reklama</span><strong>Znajdź klientów w swojej dzielnicy.</strong>
        <p>Wybierz miejsce i termin kampanii w Warszawa Usługi.</p></div>
      <button class="btn" type="button" data-dialog="ads">Zobacz możliwości ${icon('arrow-up', 18)}</button>
    </aside>`;
  }

  function businessDirectory() {
    return `<section class="section" id="firmy">
      ${sectionHead('Polecane firmy', linkArrow(listUrl({ kategoria: 'uslugi' }), 'Szukaj usług'))}
      <div class="company-grid">${companies.map((company, index) => `<article class="company">
        <div class="company-photo">${image(company.image, '')}<span class="company-initial" aria-hidden="true">${company.initial}</span></div>
        <div class="company-copy"><h3><button type="button" data-dialog="company:${index}">${company.title}</button></h3>
          <p>${company.specialty}</p><small>${icon('map-pin', 15)} ${company.location}</small></div>
      </article>`).join('')}</div>
    </section>`;
  }

  function popularServices() {
    return `<section class="section" id="uslugi">
      ${sectionHead('Popularne usługi')}
      <ul class="service-list">${services.map(service => `<li><a href="${listUrl(service.query)}">${icon(service.icon, 21)}${service.title}${icon('arrow-up', 15)}</a></li>`).join('')}</ul>
    </section>`;
  }

  function jobBoard() {
    return `<section class="section job-board" id="zlecenia">
      ${sectionHead('Giełda zleceń', '<button class="text-link" type="button" data-dialog="job-create">Dodaj zlecenie' + icon('plus', 18) + '</button>')}
      <div class="job-list">${jobs.map((job, index) => `<button class="job-row" type="button" data-dialog="job:${index}">
        <span><strong>${job.title}</strong><small>${icon('map-pin', 15)} ${job.location}</small></span><span class="job-price">${job.budget}</span>${icon('arrow-up', 18)}
      </button>`).join('')}</div>
    </section>`;
  }

  function neighborhoods() {
    return `<section class="section districts" id="dzielnice">
      <div class="districts-intro">${icon('map-pin', 26)}<h2>Warszawa dzielnicami</h2><p>Sprawdź ogłoszenia z wybranej części miasta.</p></div>
      <ul>${districts.map(name => `<li><a href="${listUrl({ lokalizacja: name })}">${name}</a></li>`).join('')}</ul>
    </section>`;
  }

  function guideArticles() {
    return `<section class="section" id="poradniki">
      ${sectionHead('Poradniki lokalne')}
      <div class="guide-grid">${guides.map((guide, index) => `<article class="guide">
        ${image(guide.image, '')}<div class="guide-copy"><p class="listing-category">${guide.topic}</p>
        <h3><button type="button" data-dialog="guide:${index}">${guide.title} ${icon('arrow-up', 17)}</button></h3></div>
      </article>`).join('')}</div>
    </section>`;
  }

  function footer() {
    return `<footer class="site-footer">
      <div class="shell footer-main">
        <div><a class="footer-brand" href="index.html">Warszawa Usługi</a><p>Ogłoszenia, firmy i zlecenia<br>z Warszawy i okolic.</p></div>
        <div><h2>Odkrywaj</h2><a href="index.html#kategorie">Kategorie</a><a href="index.html#dzielnice">Dzielnice</a><a href="index.html#poradniki">Poradniki</a></div>
        <div><h2>Dla firm</h2><a href="index.html#firmy">Katalog firm</a><a href="index.html#zlecenia">Giełda zleceń</a><button type="button" data-dialog="ads">Oferta reklamowa</button></div>
        <div><h2>Informacje</h2><button type="button" data-dialog="help">Centrum pomocy</button><button type="button" data-dialog="legal">Regulamin i prywatność</button><a href="../index.html">Projekty graficzne</a></div>
      </div>
      <div class="shell footer-bottom"><span>Warszawa Usługi</span><span>Prototyp · dane demonstracyjne</span></div>
    </footer>`;
  }

  function breadcrumbs(items) {
    return `<nav aria-label="Ścieżka nawigacji" class="breadcrumbs"><ol>
      <li><a href="index.html">Strona główna</a></li>
      ${items.map(([name, href]) => href ? `<li><a href="${href}">${name}</a></li>` : `<li aria-current="page">${name}</li>`).join('')}
    </ol></nav>`;
  }

  window.WarszawaUI = {
    icon, money, calendar, listUrl, detailUrl, image, locationOptions, header, mobileNav,
    searchForm, sectionHead, linkArrow, categoryTiles, categoryRail, listingCard, formattedPrice,
    favoriteButton, featured, recent, advertisement, businessDirectory, popularServices,
    jobBoard, neighborhoods, guideArticles, footer, breadcrumbs,
  };
})();
