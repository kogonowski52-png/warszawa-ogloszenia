(() => {
  const { categories, districts, surroundings, listings, companies, jobs, guides } = window.WarszawaData;
  const ui = window.WarszawaUI;
  const concept = window.WarszawaConcept;
  const page = document.body.dataset.page;
  const content = document.querySelector('#glowna-tresc');
  const storageKey = 'warszawa-uslugi-obserwowane';
  const params = new URLSearchParams(location.search);
  const favoriteIds = restoreFavorites();

  function restoreFavorites() {
    try {
      const values = JSON.parse(localStorage.getItem(storageKey) ?? '[]');
      return new Set(Array.isArray(values) ? values.filter(id => listings.some(listing => listing.id === id)) : []);
    } catch {
      return new Set();
    }
  }

  function storeFavorites() {
    try {
      localStorage.setItem(storageKey, JSON.stringify([...favoriteIds]));
    } catch {
      // The current view remains usable when the browser restricts storage.
    }
  }

  function syncFavoriteButtons() {
    for (const button of document.querySelectorAll('[data-favorite]')) {
      const active = favoriteIds.has(button.dataset.favorite);
      button.setAttribute('aria-pressed', String(active));
      const text = button.querySelector('span');
      if (text) text.textContent = active ? 'Obserwujesz' : 'Obserwuj';
    }
  }

  function htmlEscape(value) {
    return value.replace(/[&<>"']/g, character => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
  }

  function normalize(value) {
    return value.toLocaleLowerCase('pl-PL').replaceAll('ł', 'l')
      .normalize('NFD').replace(/\p{Diacritic}/gu, '');
  }

  function filterMarkup() {
    return `<details class="filter-panel">
      <summary>${ui.icon('sliders', 20)} Filtry ${ui.icon('chevron', 16)}</summary>
      <form class="filter-form" id="filtry">
        <label>Kategoria<select name="kategoria"><option value="">Wszystkie kategorie</option>
          ${categories.map(item => `<option value="${item.id}">${item.name}</option>`).join('')}</select></label>
        <label>Dzielnica lub miejscowość<select name="lokalizacja">${ui.locationOptions()}</select></label>
        <fieldset><legend>Cena w PLN</legend><div class="price-range">
          <label>Od<input type="number" name="od" min="0" max="100000000" step="1" inputmode="numeric" placeholder="0"></label>
          <label>Do<input type="number" name="do" min="0" max="100000000" step="1" inputmode="numeric" placeholder="Dowolna"></label>
        </div></fieldset>
        <button class="btn btn-primary" type="submit">Zastosuj filtry</button>
        <button class="text-link filter-reset" type="button">Wyczyść filtry</button>
      </form>
    </details>`;
  }

  function showList(favorites) {
    const allowedSorts = ['najnowsze', 'promowane', 'cena-rosnaco', 'cena-malejaco'];
    const defaultView = concept.defaultView ?? 'siatka';
    const requestedView = params.get('widok');
    const validPrice = value => /^\d{1,9}$/.test(value ?? '') && Number(value) <= 100000000 ? value : '';
    const filters = {
      q: (params.get('q') ?? '').trim().slice(0, 100),
      kategoria: categories.find(item => item.id === params.get('kategoria'))?.id ?? '',
      lokalizacja: [...districts, ...surroundings].find(item => item === params.get('lokalizacja')) ?? '',
      od: validPrice(params.get('od')),
      do: validPrice(params.get('do')),
      sortuj: allowedSorts.includes(params.get('sortuj')) ? params.get('sortuj') : 'najnowsze',
      widok: ['lista', 'siatka'].includes(requestedView) ? requestedView : defaultView,
    };
    if (filters.od && filters.do && Number(filters.od) > Number(filters.do)) filters.do = '';
    const heading = favorites ? 'Obserwowane ogłoszenia' : 'Ogłoszenia z Warszawy i okolic';
    content.innerHTML = `<div class="list-banner"><div class="shell">
      ${ui.breadcrumbs([[heading]])}<h1>${heading}</h1>
      ${ui.searchForm({ compact: true })}
    </div></div>
    <div class="shell search-layout">
      <aside class="filter-sidebar" aria-label="Filtry ogłoszeń">${filterMarkup()}</aside>
      <section class="search-results" aria-labelledby="wyniki-tytul">
        <div class="results-head"><div><h2 id="wyniki-tytul"></h2><p class="result-count" role="status"></p></div>
          <div class="result-tools">
            <label><span>Sortuj</span><select name="sortuj" aria-label="Sortowanie">
              <option value="najnowsze">Od najnowszych</option><option value="promowane">Promowane</option>
              <option value="cena-rosnaco">Cena rosnąco</option><option value="cena-malejaco">Cena malejąco</option>
            </select></label>
            <div class="view-toggle" role="group" aria-label="Widok ogłoszeń">
              <button type="button" class="icon-button" data-view="siatka" aria-label="Siatka" aria-pressed="false">${ui.icon('grid', 19)}</button>
              <button type="button" class="icon-button" data-view="lista" aria-label="Lista" aria-pressed="false">${ui.icon('list', 19)}</button>
            </div>
          </div>
        </div>
        <div class="listings-grid all-results" id="wyniki"></div>
      </section>
    </div>`;
    const filterPanel = content.querySelector('.filter-panel');
    if (matchMedia('(min-width: 860px)').matches) filterPanel.open = true;

    const term = content.querySelector('.search-form');
    const form = content.querySelector('.filter-form');
    const sort = content.querySelector('[name="sortuj"]');
    const results = content.querySelector('#wyniki');
    const count = content.querySelector('.result-count');
    const resultHeading = content.querySelector('#wyniki-tytul');
    const viewButtons = content.querySelectorAll('[data-view]');

    function updateUrl() {
      const url = ui.listUrl({
        ...filters,
        sortuj: filters.sortuj === 'najnowsze' ? '' : filters.sortuj,
        widok: filters.widok === defaultView ? '' : filters.widok,
        obserwowane: favorites ? '1' : '',
      });
      if (location.protocol !== 'file:') history.replaceState(null, '', url);
    }

    function chooseResults() {
      const terms = normalize(filters.q).split(/\s+/).filter(Boolean);
      return listings.filter(listing => {
        if (favorites && !favoriteIds.has(listing.id)) return false;
        if (filters.kategoria && filters.kategoria !== listing.category) return false;
        if (filters.lokalizacja && filters.lokalizacja !== listing.location) return false;
        if (filters.od && listing.price < Number(filters.od)) return false;
        if (filters.do && listing.price > Number(filters.do)) return false;
        const category = categories.find(item => item.id === listing.category);
        const haystack = normalize([listing.title, listing.location, category.name, listing.description].join(' '));
        return terms.every(searchTerm => haystack.includes(searchTerm));
      }).sort((first, second) => {
        if (filters.sortuj === 'cena-rosnaco' && first.price !== second.price) return first.price - second.price;
        if (filters.sortuj === 'cena-malejaco' && first.price !== second.price) return second.price - first.price;
        if (filters.sortuj === 'promowane' && first.promoted !== second.promoted) {
          return Number(Boolean(second.promoted)) - Number(Boolean(first.promoted));
        }
        return second.date.localeCompare(first.date) || first.id.localeCompare(second.id);
      });
    }

    function renderResults() {
      const found = chooseResults();
      const categoryName = categories.find(item => item.id === filters.kategoria)?.name;
      resultHeading.textContent = filters.q ? `Wyniki dla „${filters.q}”` : categoryName || (favorites ? 'Twoje zapisane oferty' : 'Wszystkie ogłoszenia');
      count.textContent = `Liczba wyników: ${found.length}${filters.lokalizacja ? ' · ' + filters.lokalizacja : ''}`;
      results.classList.toggle('as-list', filters.widok === 'lista');
      results.innerHTML = found.length ? found.map(listing => ui.listingCard(listing)).join('') :
        `<div class="empty-state">${ui.icon(favorites ? 'heart' : 'search', 29)}<h3>Brak ogłoszeń</h3>
        <p>${favorites ? 'Użyj ikony serca przy ofercie, aby do niej wrócić.' : 'Zmień lokalizację, kategorię lub zakres ceny.'}</p>
        <a class="btn btn-secondary" href="lista.html">Przejdź do ogłoszeń</a></div>`;
      for (const button of viewButtons) button.setAttribute('aria-pressed', String(filters.widok === button.dataset.view));
      syncFavoriteButtons();
    }

    function syncFields() {
      term.elements.q.value = filters.q;
      term.elements.lokalizacja.value = filters.lokalizacja;
      for (const name of ['kategoria', 'lokalizacja', 'od', 'do']) form.elements[name].value = filters[name];
      sort.value = filters.sortuj;
    }

    term.addEventListener('submit', event => {
      event.preventDefault();
      filters.q = term.elements.q.value.trim().slice(0, 100);
      filters.lokalizacja = term.elements.lokalizacja.value;
      syncFields();
      updateUrl();
      renderResults();
    });

    form.addEventListener('input', () => form.elements.do.setCustomValidity(''));
    form.addEventListener('submit', event => {
      event.preventDefault();
      const { od: minimum, do: maximum } = form.elements;
      if (minimum.value && maximum.value && maximum.valueAsNumber < minimum.valueAsNumber) {
        maximum.setCustomValidity('Cena maksymalna musi być równa cenie minimalnej lub od niej wyższa.');
        maximum.reportValidity();
        return;
      }
      filters.kategoria = form.elements.kategoria.value;
      filters.lokalizacja = form.elements.lokalizacja.value;
      filters.od = minimum.value === '' ? '' : String(minimum.valueAsNumber);
      filters.do = maximum.value === '' ? '' : String(maximum.valueAsNumber);
      syncFields();
      updateUrl();
      renderResults();
    });

    form.querySelector('.filter-reset').addEventListener('click', () => {
      for (const name of ['q', 'kategoria', 'lokalizacja', 'od', 'do']) filters[name] = '';
      form.elements.do.setCustomValidity('');
      syncFields();
      updateUrl();
      renderResults();
    });

    sort.addEventListener('change', () => {
      filters.sortuj = sort.value;
      updateUrl();
      renderResults();
    });

    for (const button of viewButtons) {
      button.addEventListener('click', () => {
        filters.widok = button.dataset.view;
        updateUrl();
        renderResults();
      });
    }

    if (favorites) document.addEventListener('favoritechange', () => {
      renderResults();
      resultHeading.tabIndex = -1;
      resultHeading.focus({ preventScroll: true });
    });
    syncFields();
    renderResults();
  }

  function showDetail() {
    const listing = listings.find(item => item.id === params.get('id'));
    if (!listing) {
      content.innerHTML = `<div class="shell empty-state"><h1>Nie znaleziono ogłoszenia</h1>
        <a class="btn btn-primary" href="lista.html">Wróć do ogłoszeń</a></div>`;
      return;
    }
    const category = categories.find(item => item.id === listing.category);
    const gallery = [listing.image, ...(listing.gallery ?? [])];
    const suggested = listings.filter(item => item.id !== listing.id && item.category === listing.category);
    document.title = `${listing.title} · Warszawa Usługi`;
    const heading = `<div class="detail-heading">
      <a class="listing-category" href="${ui.listUrl({ kategoria: category.id })}">${category.name}</a>
      <h1>${listing.title}</h1>
    </div>`;
    const gallerySection = `<section class="detail-gallery" aria-label="Zdjęcia ogłoszenia">
          <div class="main-image">${ui.image(listing.image, listing.alt, { eager: true })}
            ${listing.promoted ? '<span class="promotion-label">Promowane</span>' : ''}
          </div>
          ${gallery.length > 1 ? `<div class="thumbnails" role="group" aria-label="Wybór zdjęcia">
            ${gallery.map((name, index) => `<button type="button" data-gallery="${name}" data-index="${index}" aria-pressed="${index === 0}"
              aria-label="Zdjęcie ${index + 1} z ${gallery.length}">${ui.image(name, '')}</button>`).join('')}
          </div>` : ''}
        </section>`;
    const editorial = concept.detailLayout === 'editorial';
    const summary = `<div class="detail-summary">
          ${editorial ? '' : heading}<p class="detail-price">${ui.formattedPrice(listing)}</p>
          <div class="detail-location"><span>${ui.icon('map-pin', 19)} ${listing.location}</span>
            <span>${ui.icon('clock', 19)} ${ui.calendar.format(new Date(listing.date))}</span></div>
          <div class="detail-actions">
            <button type="button" class="btn btn-primary" data-dialog="contact">${ui.icon('chat', 19)} Skontaktuj się</button>
            ${ui.favoriteButton(listing, true)}
          </div>
          <div class="seller"><span class="seller-avatar" aria-hidden="true">${listing.seller[0]}</span>
            <div><small>Ogłoszeniodawca</small><strong>${listing.seller}</strong></div></div>
        </div>`;
    const overview = concept.detailLayout === 'summary-first' ? summary + gallerySection : gallerySection + summary;
    content.innerHTML = `<div class="shell detail-page">
      ${ui.breadcrumbs([['Ogłoszenia', 'lista.html'], [category.name, ui.listUrl({ kategoria: category.id })], [listing.title]])}
      ${editorial ? heading : ''}
      <div class="detail-grid">
        ${overview}
        <div class="detail-description">
          <section><h2>O ogłoszeniu</h2><p>${listing.description}</p></section>
          <section><h2>Szczegóły</h2><dl class="spec-list">
            ${listing.specs.map(([name, value]) => `<div><dt>${name}</dt><dd>${value}</dd></div>`).join('')}
          </dl></section>
          <section><h2>Warunki oferty</h2><p>${listing.terms}</p></section>
        </div>
        <aside class="detail-tip">${ui.icon('info', 22)}<div><h2>Bezpieczny kontakt</h2>
          <p>Ustal szczegóły w rozmowie. Chroń dane logowania i kody płatności.</p>
          <button type="button" class="text-link" data-dialog="report">Zgłoś ogłoszenie</button></div></aside>
      </div>
      ${suggested.length ? `<section class="section">${ui.sectionHead('Podobne ogłoszenia')}<div class="listings-grid">${suggested.map(item => ui.listingCard(item)).join('')}</div></section>` : ''}
    </div>`;
    const mainImage = content.querySelector('.main-image img');
    const buttons = content.querySelectorAll('[data-gallery]');
    for (const button of buttons) {
      button.addEventListener('click', () => {
        mainImage.src = `../shared/images/${button.dataset.gallery}.webp`;
        mainImage.alt = button.dataset.index === '0' ? listing.alt : `Zdjęcie ${Number(button.dataset.index) + 1} oferty: ${listing.title}`;
        for (const other of buttons) other.setAttribute('aria-pressed', String(other === button));
      });
    }
  }

  const favorites = page === 'list' && params.get('obserwowane') === '1';
  content.insertAdjacentHTML('beforebegin', ui.header(page));
  content.insertAdjacentHTML('afterend', `${ui.footer()}${ui.mobileNav(page, favorites)}
    <dialog class="dialog" aria-labelledby="dialog-heading">
      <form method="dialog" class="dialog-close"><button type="submit" class="icon-button" aria-label="Zamknij">${ui.icon('x', 21)}</button></form>
      <h2 id="dialog-heading"></h2><div class="dialog-content"></div>
    </dialog>
    <p class="sr-only" aria-live="polite" id="favorite-status"></p>`);
  if (page === 'home') content.innerHTML = concept.home(ui);
  if (page === 'list') showList(favorites);
  if (page === 'detail') showDetail();
  syncFavoriteButtons();

  const dialog = document.querySelector('.dialog');
  const dialogTitle = dialog.querySelector('h2');
  const dialogContent = dialog.querySelector('.dialog-content');
  const informationalDialogs = {
    account: ['Moje konto', '<p>W portalu konto pozwoli zarządzać wiadomościami i ogłoszeniami. W prototypie możesz zacząć od obserwowania ofert.</p>' + ui.linkArrow(ui.listUrl({ obserwowane: '1' }), 'Obserwowane ogłoszenia')],
    ads: ['Reklama lokalna', '<p>Wybierz powierzchnię, dzielnicę, kategorię i termin emisji. Materiały reklamowe przejdą moderację przed startem kampanii.</p><p>To prezentacja oferty reklamowej.</p>'],
    help: ['Centrum pomocy', '<p>Użyj wyszukiwarki z lokalizacją. Serce przy ofercie dodaje ją do obserwowanych na tym urządzeniu.</p>'],
    legal: ['Regulamin i prywatność', '<p>Dokumenty prawne portalu wymagają weryfikacji przed publikacją. Prototyp zapisuje tylko identyfikatory obserwowanych ofert w pamięci przeglądarki.</p>'],
    contact: ['Skontaktuj się', '<p>W tym podglądzie możesz zobaczyć ścieżkę kontaktu. Trwałe rozmowy i dane kontaktowe pojawią się w aplikacji po uruchomieniu modułu wiadomości.</p>'],
    report: ['Zgłoś ogłoszenie', '<p>W portalu podasz powód zgłoszenia i otrzymasz informację o decyzji moderatora. Oglądasz ogłoszenie demonstracyjne.</p>'],
  };

  function showDialog(key) {
    const [kind, index] = key.split(':');
    let copy = informationalDialogs[key];
    if (kind === 'guide' && guides[index]) copy = [guides[index].title, `<p>${guides[index].text}</p>`];
    if (kind === 'company' && companies[index]) {
      const company = companies[index];
      copy = [company.title, `<p>${company.specialty} · ${company.location}</p>
        ${ui.linkArrow(ui.detailUrl(company.listing), 'Zobacz przykładową ofertę')}`];
    }
    if (kind === 'job' && jobs[index]) {
      const job = jobs[index];
      copy = [job.title, `<p>${job.location} · Budżet ${job.budget.toLocaleLowerCase('pl-PL')}</p>
        ${ui.linkArrow(ui.detailUrl(job.listing), 'Sprawdź ofertę pasującego wykonawcy')}`];
    }
    if (kind === 'add' || kind === 'job-create') {
      copy = [kind === 'add' ? 'Dodaj ogłoszenie' : 'Dodaj zlecenie', `
        <form class="draft-form"><label>Tytuł<input name="title" maxlength="80" required placeholder="Wpisz przykładowy tytuł"></label>
          <label>Kategoria<select name="category">${categories.map(item => `<option>${item.name}</option>`).join('')}</select></label>
          <button type="submit" class="btn btn-primary">Zobacz podgląd</button>
        </form>`];
    }
    if (!copy) return;
    dialogTitle.textContent = copy[0];
    dialogContent.innerHTML = copy[1];
    const draft = dialogContent.querySelector('.draft-form');
    draft?.addEventListener('submit', event => {
      event.preventDefault();
      const title = draft.elements.title.value.trim();
      if (!title) {
        draft.elements.title.value = '';
        draft.elements.title.reportValidity();
        return;
      }
      dialogTitle.textContent = 'Podgląd szkicu';
      dialogContent.innerHTML = `<p class="draft-preview"><strong>${htmlEscape(title)}</strong></p><p>Podgląd demonstracyjny · szkic dostępny w tym oknie.</p>`;
      dialog.querySelector('.dialog-close button').focus();
    });
    dialog.showModal();
  }

  document.addEventListener('click', event => {
    const dialogButton = event.target.closest('button[data-dialog]');
    if (dialogButton) showDialog(dialogButton.dataset.dialog);
    const favorite = event.target.closest('button[data-favorite]');
    if (favorite) {
      const id = favorite.dataset.favorite;
      const active = favoriteIds.has(id);
      if (active) favoriteIds.delete(id);
      else favoriteIds.add(id);
      storeFavorites();
      syncFavoriteButtons();
      document.querySelector('#favorite-status').textContent = active ? 'Usunięto z obserwowanych.' : 'Dodano do obserwowanych.';
      document.dispatchEvent(new Event('favoritechange'));
    }
  });

  if (location.hash) {
    requestAnimationFrame(() => document.getElementById(location.hash.slice(1))?.scrollIntoView());
  }
})();
