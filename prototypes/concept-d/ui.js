(() => {
  const data = window.WarszawaData;
  const icon = window.wuIcon;
  const money = new Intl.NumberFormat('pl-PL', { style: 'currency', currency: 'PLN', maximumFractionDigits: 0, useGrouping: 'always' });
  const calendar = new Intl.DateTimeFormat('pl-PL', { dateStyle: 'medium', timeZone: 'Europe/Warsaw' });
  const params = new URLSearchParams(location.search);
  const ads = params.get('reklamy') !== '0';
  const route = (view = 'start', values = {}) => {
    const query = new URLSearchParams({ ...(view !== 'start' && { widok: view }), ...(!ads && { reklamy: '0' }), ...values });
    return `index.html${query.size ? '?' + query.toString().replaceAll('&', '&amp;') : ''}`;
  };
  const clean = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[char]);
  const link = (view, label, values = {}, style = '') => `<a${style ? ` class="${style}"` : ''} href="${route(view, values)}">${label}</a>`;
  const btn = (view, label, values = {}, secondary = false) => link(view,label,values,`btn ${secondary ? 'secondary' : 'primary'}`);
  const heading = (title, action = '') => `<div class="section-head"><h2>${title}</h2>${action}</div>`;
  const textLink = (view, label, values = {}) => link(view,`${label} ${icon('arrow',17)}`,values,'text-link');
  const photo = (name, alt = '', eager = false) => `<img src="../shared/images/${name}.webp" width="600" height="400" alt="${clean(alt)}" ${eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async">`;
  const previewPhoto = (name, alt, eager = false) => `<picture><source media="(max-resolution: 1.5dppx)" srcset="cards/${name}.webp">${photo(name,alt,eager)}</picture>`;
  const price = item => `${item.from ? 'od ' : ''}${money.format(item.price)}${item.unit ? ` <small>${item.unit}</small>` : ''}`;
  const date = item => calendar.format(new Date(item.date));
  const companies = data.companies;
  const companyListings = { 'mieszkanie-powisle':'firma-lokali', 'elektryk-mokotow':'prad-lokalnie', 'zabudowa-kuchni':'warsztat-rzeczy', 'praca-w-kwiaciarni':'paproc', 'samochod-ochota':'auto-ochota' };
  const verified = new Set(['elektryk-mokotow','zabudowa-kuchni']);
  const family = item => ({ nieruchomosci:'property', praca:'job', uslugi:'service', remonty:'service', motoryzacja:'car' })[item.category] ?? 'product';
  const listings = data.listings.map(item=>item.id==='samochod-ochota' ? {...item,promoted:true} : item);
  const category = id => data.categories.find(row => row.id === id);
  const favorite = item => `<button data-favorite="${item.id}" class="icon-btn favorite" type="button" aria-pressed="false" aria-label="Obserwuj: ${item.title}">${icon('heart',20)}</button>`;

  function card(item, eager = false) {
    const type = family(item);
    const tags = item.specs.slice(0, type === 'car' ? 3 : 2);
    const optimizedImage = previewPhoto(item.image,item.alt,eager);
    return `<article class="listing card-${type}">
      <div class="cover">${link('oferta', optimizedImage, { id:item.id })}${item.promoted ? '<span class="tag promoted">Promowane</span>' : ''}${favorite(item)}</div>
      <div class="listing-body">
        <div class="card-meta"><span>${category(item.category).name}</span><time datetime="${item.date}">${date(item)}</time></div>
        <h3>${link('oferta', item.title, { id:item.id })}</h3>
        <p class="price">${price(item)}</p>
        <ul class="spec-chips" aria-label="Parametry">${tags.map(([label,value]) => `<li title="${label}">${label==='Pokoje' ? value + ' pok.' : value}</li>`).join('')}</ul>
        <div class="card-place">${icon('map-pin',15)} ${item.location}</div>
        <div class="seller-type">${companyListings[item.id] ? 'Firma' : 'Ogłoszeniodawca prywatny'}${verified.has(item.id) ? '<span class="tag verified">Zweryfikowana firma</span>' : ''}</div>
      </div>
    </article>`;
  }

  function options(values, selected = '') {
    return values.map(entry => {
      const [value,name] = Array.isArray(entry) ? entry : [entry,entry];
      return `<option value="${clean(value)}"${value===selected?' selected':''}>${clean(name)}</option>`;
    }).join('');
  }

  const categoryOptions = (selected = '') => options([['','Wszystkie kategorie'],...data.categories.map(item=>[item.id,item.name])],selected);
  const placeOptions = (selected = '') => options([['','Warszawa i okolice'],...data.districts,...data.surroundings],selected);
  function search(compact = false) {
    return `<form class="search ${compact?'search-compact':''}" role="search" data-search>
      <label>${icon('search',21)}<span class="sr">Szukana fraza</span><input type="search" name="q" maxlength="80" placeholder="Czego szukasz?" value="${clean(params.get('q'))}"></label>
      <label>${icon('grid',19)}<span class="sr">Kategoria</span><select name="kat">${categoryOptions(params.get('kat'))}</select></label>
      <label>${icon('map-pin',19)}<span class="sr">Lokalizacja</span><select name="miejsce">${placeOptions(params.get('miejsce'))}</select></label>
      <button class="btn primary" type="submit">Szukaj ${icon('arrow',17)}</button>
    </form>`;
  }

  function section(title, content, action = '') {
    return `<section class="section">${heading(title,action)}${content}</section>`;
  }

  const grid = (items, eager = false) => `<div class="listing-grid">${items.map((item,index) => card(item,eager && index===0)).join('')}</div>`;
  const empty = (title, description, action = '') => `<div class="empty">${icon('search',28)}<h2>${title}</h2><p>${description}</p>${action}</div>`;
  const page = (title, content, { intro = '', action = '' } = {}) => `<div class="wrap page">
    <nav class="crumb" aria-label="Ścieżka">${link('start','Strona główna')} <span aria-hidden="true">/</span> <span aria-current="page">${title}</span></nav>
    <div class="page-head"><div><h1>${title}</h1>${intro ? `<p>${intro}</p>` : ''}</div>${action}</div>${content}</div>`;
  const panel = (title, content) => `<section class="panel"><h2>${title}</h2>${content}</section>`;
  const field = (label, name, type = 'text', value = '') => `<label class="field"><span>${label}</span><input type="${type}" name="${name}" value="${clean(value)}" required></label>`;
  const select = (label, name, values, selected) => `<label class="field"><span>${label}</span><select name="${name}">${options(values,selected)}</select></label>`;
  const textarea = (label, name, value = '') => `<label class="field"><span>${label}</span><textarea rows="4" name="${name}" required>${clean(value)}</textarea></label>`;
  const submit = label => `<button class="btn primary" type="submit">${label}</button>`;
  const controls = (content, message, next = '') => `<form class="form-layout" data-demo-form data-message="${clean(message)}" data-next="${next}">${content}</form>`;
  const table = (caption, cols, rows) => `<div class="table-wrap" tabindex="0" role="region" aria-label="${caption}"><table>
    <caption class="sr">${caption}</caption><thead><tr>${cols.map(col=>`<th scope="col">${col}</th>`).join('')}</tr></thead>
    <tbody>${rows.map(row=>`<tr>${row.map(cell=>`<td>${cell}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  const status = (label,tone = 'neutral') => `<span class="tag status-${tone}">${label}</span>`;
  const metric = (label,value,info = '') => `<div class="metric"><span>${label}</span><strong>${value}</strong>${info ? `<small>${info}</small>` : ''}</div>`;
  const scoreChart = (title, points) => `<figure class="chart"><figcaption>${title}</figcaption><ul>${points.map(([label,value])=>`<li><span>${label}</span><div class="bar" style="--pct:${value}%" aria-hidden="true"></div><strong>${value}</strong></li>`).join('')}</ul></figure>`;

  function advert(format) {
    if (!ads) return '';
    const company = format === '300x600' ? 'Paproć Studio' : 'Warsztat Rzeczy';
    const title = format === '300x600' ? 'Kwiaty na wyjątkowy dzień' : 'Meble na wymiar z Warszawy';
    return `<aside class="ad-slot slot-${format}" aria-label="Reklama demonstracyjna">
      <div class="ad-unit"><span class="ad-label">Reklama · demo</span><div><strong>${title}</strong><p>${company}</p></div>
      ${link('firma','Zobacz profil '+icon('arrow-up',14),{firma: format==='300x600'?'paproc':'warsztat-rzeczy'},'ad-cta')}</div></aside>`;
  }

  const viewGroups = {
    'Rynek': [['start','Strona główna'],['lista','Lista ogłoszeń'],['oferta','Szczegóły ogłoszenia'],['kategorie','Kategorie i podkategorie'],['dzielnica','Strona dzielnicy'],['szukaj','Wyniki wyszukiwania'],['mapa','Ogłoszenia na mapie'],['firmy','Katalog firm'],['firma','Profil przedsiębiorstwa'],['zlecenia','Giełda zleceń'],['zlecenie','Szczegóły zlecenia']],
    'Konto': [['dodaj','Dodaj ogłoszenie'],['edytuj','Edytuj ogłoszenie'],['logowanie','Logowanie'],['rejestracja','Rejestracja'],['konto','Panel użytkownika'],['moje','Moje ogłoszenia'],['ulubione','Ulubione'],['wiadomosci','Wiadomości'],['powiadomienia','Powiadomienia'],['statystyki','Statystyki ogłoszeń'],['panel-firmy','Panel firmowy']],
    'Sprzedaż i reklama': [['cennik','Cennik'],['pakiety','Pakiety promowania'],['abonamenty','Abonamenty'],['platnosc','Koszyk i płatność'],['zamowienia','Historia zamówień'],['reklamodawca','Panel reklamodawcy'],['kampania','Kreator kampanii'],['raport-kampanii','Raport kampanii']],
    'Pomoc i treści': [['poradniki','Poradniki'],['artykul','Artykuł'],['pomoc','Centrum pomocy'],['kontakt','Kontakt']],
    'Administracja': [['admin','Panel administracyjny'],['moderacja','Moderacja ogłoszeń'],['admin-reklamy','Zarządzanie reklamami'],['admin-uzytkownicy','Zarządzanie użytkownikami'],['finanse','Raporty finansowe'],['bledy','Błędy i stany puste']],
  };
  window.WUD = { data, icon, money, params, ads, route, clean, link, btn, heading, textLink, photo, previewPhoto, price, date,
    companies, companyListings, verified, listings, category, favorite, card, options, categoryOptions, placeOptions, search,
    section, grid, empty, page, panel, field, select, textarea, submit, controls, table, status, metric, scoreChart, advert, viewGroups };
})();
