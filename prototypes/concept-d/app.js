(() => {
  const U = window.WUD;
  const { data, icon, link, btn, route, clean, params, ads, viewGroups } = U;
  const screens = { ...window.WUDMarket, ...window.WUDPanels };
  const id = params.get('widok') ?? 'start';
  const content = document.querySelector('#tresc');
  const dialog = document.querySelector('#dialog');
  const toast = document.querySelector('#toast');
  const stored = 'warszawa-uslugi-d-ulubione';
  const favorites = new Set();
  try {
    const saved = JSON.parse(localStorage.getItem(stored) ?? '[]');
    if (Array.isArray(saved)) for (const offer of U.listings) if (saved.includes(offer.id)) favorites.add(offer.id);
  } catch {
    // Widoki nadal działają, gdy przeglądarka blokuje pamięć lokalną.
  }
  window.WUDState = { favorites };

  const actionLink = (name,label,symbol) => link(name,`${icon(symbol,20)}<span>${label}</span>`,{},'header-action');
  document.querySelector('#header').innerHTML = `
    <div class="topline"><div class="wrap"><span>Prototyp · dane demonstracyjne</span><a href="../index.html">Archiwum A–C</a>${link('komponenty','Komponenty')}</div></div>
    <header class="site-header"><div class="wrap masthead">
      ${link('start','<img src="logo.svg" width="216" height="46" alt="Warszawa Usługi">',{},'brand')}
      <button type="button" class="head-place" data-dialog="location" aria-label="Wybierz lokalizację">${icon('map-pin',19)} <span>Warszawa</span> ${icon('chevron',13)}</button>
      <nav class="head-links" aria-label="Konto i wiadomości">
        ${actionLink('ulubione','Ulubione','heart')}${actionLink('wiadomosci','Wiadomości','chat')}${actionLink('konto','Moje konto','user')}
        ${btn('dodaj',icon('plus',18)+' Dodaj ogłoszenie')}
      </nav>
    </div><div class="nav-band"><div class="wrap nav-row">
      <details class="mega"><summary>${icon('grid',19)} Kategorie ${icon('chevron',14)}</summary>
        <div class="mega-panel"><div class="mega-grid">${data.categories.map(item=>link('kategorie',icon(item.icon,20)+' '+item.name,{kat:item.id})).join('')}</div>
        ${ads?link('lista','Meble na wymiar <span class="tag promoted">Kategoria sponsorowana · demo</span>',{kat:'remonty'},'sponsor-category'):''}
        </div></details>
      <nav class="site-menu" aria-label="Menu główne">${link('lista','Ogłoszenia')}${link('firmy','Firmy')}${link('zlecenia','Zlecenia')}${link('poradniki','Poradniki')}${link('cennik','Cennik')}</nav>
      ${link('reklamodawca','Reklama '+icon('arrow-up',15),{},'nav-business')}
    </div></div></header>`;

  const mobile = [['start','Start','home'],['lista','Szukaj','search'],['dodaj','Dodaj','plus'],['ulubione','Ulubione','heart'],['konto','Konto','user']];
  document.querySelector('#footer').innerHTML = `<footer class="footer"><div class="wrap">
    <div class="footer-grid"><div><strong>Warszawa Usługi</strong><p>Ogłoszenia z Warszawy i okolic.</p>${link('dzielnica','Zobacz lokalizacje')}</div>
    <div><h2>Ogłoszenia</h2>${link('kategorie','Kategorie')}${link('firmy','Katalog firm')}${link('zlecenia','Giełda zleceń')}</div>
    <div><h2>Dla firm</h2>${link('panel-firmy','Panel firmowy')}${link('cennik','Cennik')}${link('reklamodawca','Reklamodawcy')}</div>
    <div><h2>Wsparcie</h2>${link('pomoc','Centrum pomocy')}${link('kontakt','Kontakt')}${link('poradniki','Poradniki')}</div></div>
    <details class="route-directory"><summary>Spis 40 widoków prototypu</summary>
      <div class="directory-grid">${Object.entries(viewGroups).map(([group,items])=>`<section><h2>${group}</h2><ul>${items.map(([name,label])=>`<li>${link(name,label)}</li>`).join('')}</ul></section>`).join('')}</div>
    </details>
    <div class="footer-end"><span>Warszawa Usługi · Etap 02</span>${link('komponenty','Biblioteka komponentów')}</div>
    </div></footer><nav class="mobile-nav" aria-label="Nawigacja mobilna">
      ${mobile.map(([name,label,symbol])=>`<a href="${route(name)}" ${id===name?'aria-current="page"':''}>${icon(symbol,21)}<span>${label}</span></a>`).join('')}
    </nav>`;

  function updateFavorites() {
    for (const button of document.querySelectorAll('[data-favorite]')) button.setAttribute('aria-pressed',String(favorites.has(button.dataset.favorite)));
  }
  function render() {
    content.innerHTML = (Object.hasOwn(screens,id) ? screens[id] : screens.bledy)();
    document.title = content.querySelector('h1').textContent + ' · Warszawa Usługi';
    updateFavorites();
  }
  render();
  if (id==='oferta') {
    const phone = matchMedia('(max-width:680px)');
    const orderDetail = () => {
      const row = content.querySelector('.detail-grid');
      if (row) row.prepend(row.querySelector(phone.matches ? '.deal' : '.gallery'));
    };
    orderDetail();
    phone.addEventListener('change',orderDetail);
  }

  const go = (view,values) => location.assign(route(view,values).replaceAll('&amp;','&'));
  let toastTimer;
  function notify(message) {
    toast.textContent = message;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(()=>toast.textContent='',3600);
  }
  function showDialog(title,body,kind='') {
    if (dialog.open) dialog.close();
    dialog.classList.toggle('drawer',kind==='filters');
    dialog.querySelector('#dialog-title').textContent = title;
    dialog.querySelector('#dialog-content').innerHTML = body;
    dialog.showModal();
  }
  function filterDialog() {
    const priceField = (label,name) => `<label class="field"><span>${label}</span><input type="number" name="${name}" step="1" min="0" value="${clean(params.get(name))}"></label>`;
    return `<form class="form-layout" data-search data-filters>
      <input type="hidden" name="q" value="${clean(params.get('q'))}">
      <label class="field"><span>Kategoria</span><select name="kat">${U.categoryOptions(params.get('kat'))}</select></label>
      <label class="field"><span>Lokalizacja</span><select name="miejsce">${U.placeOptions(params.get('miejsce'))}</select></label>
      <div class="form-pair">${priceField('Cena od','od')}${priceField('Cena do','do')}</div>
      ${U.select('Sortuj według','sort',[['','Najnowsze'],['cena','Najniższa cena']],params.get('sort'))}
      ${U.submit('Pokaż wyniki')}${link('lista','Wyczyść filtry',{},'text-link')}</form>`;
  }
  const actionDialogs = {
    location: ['Wybierz lokalizację',`<form class="form-layout" data-search><label class="field"><span>Dzielnica lub miejscowość</span><select name="miejsce">${U.placeOptions(params.get('miejsce'))}</select></label>${U.submit('Pokaż oferty')}</form>`],
    contact: ['Kontakt z ogłoszeniodawcą',U.controls(U.textarea('Twoja wiadomość','message')+U.submit('Podgląd wiadomości'),'Wiadomość demonstracyjna.','message')],
    moderate: ['Podgląd decyzji',U.controls(U.select('Decyzja','status',['Zatwierdź','Wymaga poprawek','Odrzuć'])+U.textarea('Uzasadnienie','reason')+U.submit('Zobacz decyzję'),'Decyzja demonstracyjna.')],
    preview: ['Przykładowy modal','<p>Okno służy do zatwierdzania czynności i zamyka się klawiszem Esc.</p>'],
  };

  document.addEventListener('click', event => {
    const menu = document.querySelector('.mega');
    if (menu.open && !menu.contains(event.target)) menu.open = false;
    const favorite = event.target.closest('[data-favorite]');
    if (favorite) {
      const offer = favorite.dataset.favorite;
      const isFavorite = favorites.has(offer);
      if (isFavorite) favorites.delete(offer); else favorites.add(offer);
      try { localStorage.setItem(stored,JSON.stringify([...favorites])); } catch {}
      if (id==='ulubione') { render(); content.focus(); } else updateFavorites();
      notify(isFavorite?'Usunięto z ulubionych.':'Dodano do ulubionych.');
    }
    const slide = event.target.closest('[data-gallery]');
    if (slide) {
      const main = document.querySelector('#gallery-main img');
      main.src = `../shared/images/${slide.dataset.gallery}.webp`;
      main.alt = slide.getAttribute('aria-label') + ' ogłoszenia';
      for (const option of document.querySelectorAll('[data-gallery]')) option.setAttribute('aria-pressed',String(option===slide));
    }
    const action = event.target.closest('[data-dialog]')?.dataset.dialog;
    if (action==='filters') showDialog('Filtry ogłoszeń',filterDialog(),'filters');
    else if (action==='notice') notify('Zmiany gotowe do podglądu.');
    else if (Object.hasOwn(actionDialogs,action)) showDialog(...actionDialogs[action]);
  });

  document.addEventListener('keydown', event=>{
    const menu = document.querySelector('.mega');
    if (event.key==='Escape' && menu.open && !dialog.open) {
      menu.open = false;
      menu.querySelector('summary').focus();
    }
  });

  document.addEventListener('submit', event => {
    const form = event.target;
    if (form.matches('[data-search]')) {
      event.preventDefault();
      const values = Object.fromEntries([...new FormData(form)].filter(([,value])=>value.trim()));
      for (const key of ['od','do']) if (values[key]) values[key] = String(form.elements[key].valueAsNumber);
      if (values.od && values.do && +values.od > +values.do) {
        notify('Cena maksymalna musi być równa lub większa od minimalnej.');
        form.elements.do.focus();
        return;
      }
      go('szukaj',values);
    }
    if (form.matches('[data-demo-form]')) {
      event.preventDefault();
      const values = new FormData(form);
      const next = form.dataset.next;
      if (next==='konto') { go('konto'); return; }
      const detail = ({draft:['Podgląd ogłoszenia',values.get('title'),values.get('description')],
        message:['Podgląd wiadomości',values.get('message')],
        order:['Podgląd zamówienia',values.get('method'),'Płatności demonstracyjne pozostają w tym oknie.'],
        campaign:['Podgląd kampanii',values.get('name'),values.get('format')]})[next];
      if (detail) showDialog(detail[0],detail.slice(1).map(text=>`<p>${clean(text)}</p>`).join(''));
      else notify(form.dataset.message);
      form.querySelector('input[type="password"]')?.setAttribute('value','');
    }
  });
})();
