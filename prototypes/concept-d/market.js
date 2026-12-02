(() => {
  const U = window.WUD;
  const { data, icon, link, btn, textLink, photo, previewPhoto, listings, companies, companyListings, page, panel, grid, section, empty, table, status, params, ads, clean } = U;
  const normalize = value => String(value ?? '').toLocaleLowerCase('pl').normalize('NFD').replace(/\p{Diacritic}/gu,'').replaceAll('ł','l');
  const companyId = ['warsztat-rzeczy','prad-lokalnie','paproc'];
  const companyById = id => companies[companyId.indexOf(id)] ?? (id==='auto-ochota' ? {title:'Auto Ochota', specialty:'Samochody miejskie i obsługa zakupu', image:'auto', location:'Ochota', listing:'samochod-ochota'} : id==='firma-lokali' ? {title:'Pracownia Lokali', specialty:'Najem i obsługa nieruchomości', image:'mieszkanie', location:'Śródmieście', listing:'mieszkanie-powisle'} : companies[0]);
  const categoryLinks = () => `<div class="category-grid">${data.categories.slice(0,8).map(item=>link('kategorie',`<span>${icon(item.icon,24)}</span>${item.name}`,{kat:item.id},'category-tile')).join('')}</div>`;
  const placeLinks = items => `<div class="links-grid">${items.map(name=>link('dzielnica',`${icon('map-pin',15)} ${name}`,{miejsce:name},'place-link')).join('')}</div>`;
  const guideCards = () => `<div class="image-grid">${data.guides.map((item,index)=>`<article class="story">${link('artykul',previewPhoto(item.image,item.title),{artykul:index})}<div><p class="meta">${item.topic}${ads && index===0?' · artykuł sponsorowany · demo':''}</p><h3>${link('artykul',item.title,{artykul:index})}</h3></div></article>`).join('')}</div>`;
  const businessCards = () => `<div class="image-grid">${companies.map((item,index)=>`<article class="story">${link('firma',previewPhoto(item.image,item.title),{firma:companyId[index]})}<div>
     ${ads && index===0?'<span class="tag promoted">Firma promowana · demo</span>':''}<h3>${link('firma',item.title,{firma:companyId[index]})}</h3><p>${item.specialty}</p><p class="meta">${item.location}</p></div></article>`).join('')}</div>`;
  const jobs = () => table('Najnowsze zlecenia',['Zlecenie','Miejsce','Budżet'],data.jobs.map((item,index)=>[link('zlecenie',item.title,{zlecenie:index}),item.location,item.budget]));
  const popular = ['Mokotów','Wola','Śródmieście','Żoliborz'];
  const adVariants = () => `<nav class="ad-toggle" aria-label="Wariant układu">${link('start','Z reklamami',{reklamy:'1'},ads?'selected':'')}${link('start','Bez kampanii',{reklamy:'0'},ads?'':'selected')}</nav>`;

  function home() {
    const featuredIds = ['mieszkanie-powisle','elektryk-mokotow','samochod-ochota','aparat-bezlusterkowy'];
    const featured = featuredIds.map(id=>listings.find(item=>item.id===id));
    const newest = listings.toSorted((a,b)=>b.date.localeCompare(a.date)).slice(0,4);
    return `<div class="wrap home">
      <section class="hero" aria-labelledby="home-title">
        <picture><source media="(max-width:680px)" srcset="warszawa-mobile.webp"><img class="hero-photo" src="warszawa.webp" width="960" height="640" alt="" fetchpriority="high"></picture>
        <div class="hero-copy"><p class="local">${icon('map-pin',17)} Warszawa i okolice</p><h1 id="home-title">Twoja Warszawa.<br>Lokalne ogłoszenia.</h1><p>Znajdź usługi, rzeczy i miejsca w swojej okolicy.</p></div>
        ${U.search()}
      </section>
      <section class="category-home" aria-label="Popularne kategorie">${categoryLinks()}</section>
      ${section('Wyróżnione ogłoszenia',grid(featured,true),textLink('lista','Wszystkie ogłoszenia'))}
      ${section('Najnowsze ogłoszenia',grid(newest),textLink('lista','Zobacz najnowsze'))}
      ${U.advert('970x250')}${U.advert('320x100')}
      <div class="two-col">
        ${section('Polecane usługi',`<div class="service-links">${data.services.map(item=>link('szukaj',`${icon(item.icon,21)} <span>${item.title}</span> ${icon('arrow',17)}`,{q:item.query.q || '',kat:item.query.kategoria || 'uslugi',miejsce:item.query.lokalizacja || ''})).join('')}</div>`,textLink('lista','Wszystkie usługi',{kat:'uslugi'}))}
        ${section('Najnowsze zlecenia',jobs(),textLink('zlecenia','Giełda zleceń'))}
      </div>
      ${section('Polecane firmy',businessCards(),textLink('firmy','Katalog firm'))}
      <section class="section"><h2>Oferty według branży</h2><div class="branch-grid">
        ${['nieruchomosci','motoryzacja','praca'].map(id=>`<section class="branch"><h3>${U.category(id).name}</h3>${grid(listings.filter(item=>item.category===id).slice(0,1))}${textLink('lista','Zobacz ogłoszenia',{kat:id})}</section>`).join('')}
      </div></section>
      ${section('Popularne lokalizacje',placeLinks(popular))}
      <section class="section local-area"><div><h2>Dzielnice Warszawy</h2>${placeLinks(data.districts)}</div><div><h2>Pod Warszawą</h2>${placeLinks(data.surroundings)}</div></section>
      ${section('Poradniki',guideCards(),textLink('poradniki','Wszystkie poradniki'))}
      <section class="section business-band"><div><h2>Rozwijaj firmę lokalnie</h2><p>Dodaj profil, publikuj oferty i docieraj do klientów w Twojej dzielnicy.</p>${btn('panel-firmy','Panel firmowy',{},true)}</div><div><h2>Zareklamuj się w Warszawie</h2><p>Wybierz format, miejsce emisji i budżet kampanii.</p>${btn('reklamodawca','Oferta reklamowa',{},true)}</div></section>
      <section class="newsletter"><div><h2>Newsletter Warszawa Usługi</h2><p>Nowe ogłoszenia i wskazówki raz w tygodniu.</p></div>${U.controls(U.field('Adres e-mail','email','email')+U.submit('Zobacz podgląd zapisu'),'Zapis demonstracyjny. Adres pozostał w przeglądarce.')}</section>
      ${adVariants()}
    </div>`;
  }

  const searchValues = () => Object.fromEntries(['q','kat','miejsce','od','do','sort','tryb'].map(key=>[key,params.get(key) ?? '']).filter(([,value])=>value));
  function matches() {
    const {q,kat,miejsce,od,do:max,sort} = searchValues();
    return listings.filter(item => (!q || normalize(`${item.title} ${item.description}`).includes(normalize(q.trim()))) &&
      (!kat || item.category===kat) && (!miejsce || item.location===miejsce) &&
      (!od || item.price>=Number(od)) && (!max || item.price<=Number(max)))
      .sort((a,b)=>sort==='cena' ? a.price-b.price : b.date.localeCompare(a.date));
  }

  function result(view) {
    const isSaved = view === 'ulubione';
    const items = isSaved ? listings.filter(item=>window.WUDState.favorites.has(item.id)) : matches();
    const title = ({ lista:'Ogłoszenia z Warszawy i okolic', szukaj:'Wyniki wyszukiwania', ulubione:'Ulubione ogłoszenia' })[view];
    const pageSize = 8;
    const total = Math.max(1,Math.ceil(items.length/pageSize));
    const selected = Math.min(total, Math.max(1,parseInt(params.get('strona'),10) || 1));
    const visible = items.slice((selected-1)*pageSize,selected*pageSize);
    const compact = params.get('tryb')==='lista';
    const countLabel = items.length===1 ? 'oferta' : [2,3,4].includes(items.length) ? 'oferty' : 'ofert';
    const query = searchValues();
    const pagination = total>1 ? `<nav class="pager" aria-label="Paginacja">${Array.from({length:total},(_,i)=>`<a href="${U.route(view,{...query,strona:i+1})}" ${i+1===selected?'aria-current="page"':''} aria-label="Strona ${i+1}">${i+1}</a>`).join('')}</nav>` : '';
    const rendered = visible.map((item,i)=>`${U.card(item,i===0)}${!isSaved && i===5 ? U.advert('native') : ''}`).join('');
    return page(title,`${isSaved?'':U.search(true)}<div class="results-toolbar"><strong>${items.length} ${countLabel}</strong>
      ${isSaved?'':`<button type="button" class="btn secondary" data-dialog="filters">${icon('sliders',19)} Filtry</button>
      ${btn(view,'Siatka',{...query,tryb:'siatka'},true)}${btn(view,'Lista',{...query,tryb:'lista'},true)}${btn('mapa','Mapa',query,true)}`}</div>
      <div class="${items.length&&!isSaved&&ads?'result-layout':''}"><div>
      ${visible.length ? `<div class="listing-grid ${compact?'listing-rows':''}">${rendered}</div>${pagination}` : empty(isSaved?'Brak ulubionych':'Brak pasujących ofert',isSaved?'Użyj serca przy ogłoszeniu, aby je zachować.':'Zmień lokalizację, kategorię lub zakres ceny.',btn('lista','Pokaż wszystkie ogłoszenia'))}
      </div>${items.length&&!isSaved&&ads?`<div class="ad-rail">${U.advert('300x250')}</div>`:''}</div>${items.length&&!isSaved?U.advert('728x90'):''}`,
      { intro: params.get('q') ? `Fraza „${clean(params.get('q').slice(0,80))}”` : '' });
  }

  function detail() {
    const id = params.get('id');
    const item = id ? listings.find(row=>row.id === id) : listings[0];
    if (!item) return page('Nie znaleziono ogłoszenia',empty('Oferta niedostępna','Sprawdź adres lub przejdź do aktualnych ofert.',btn('lista','Wróć do ogłoszeń')));
    const images = [item.image,...(item.gallery ?? [])];
    return page(item.title,`<div class="detail-grid"><div class="gallery">
        <div id="gallery-main">${photo(item.image,item.alt,true)}</div>
        <div class="thumbnails" role="group" aria-label="Zdjęcia ogłoszenia">${images.map((img,i)=>`<button type="button" aria-label="Zdjęcie ${i+1}" aria-pressed="${i===0}" data-gallery="${img}">${photo(img)}</button>`).join('')}</div>
      </div><aside class="panel deal"><p class="meta">${U.category(item.category).name} · ${U.date(item)}</p>
      <p class="detail-price">${U.price(item)}</p><p>${icon('map-pin',18)} ${item.location}</p><div class="deal-actions"><button class="btn primary" data-dialog="contact">Skontaktuj się</button>${U.favorite(item)}</div>
      <hr><p class="meta">${companyListings[item.id]?'Firma':'Ogłoszeniodawca prywatny'}</p><div class="seller-profile"><strong>${item.seller}</strong> ${U.verified.has(item.id)?status('Zweryfikowana firma','ok'):''}
      ${companyListings[item.id]?textLink('firma','Profil firmy',{firma:companyListings[item.id]}):''}</div></aside></div>
      <div class="two-col detail-copy">${panel('Opis',`<p>${item.description}</p><p>${item.terms}</p>`)}
        ${panel('Parametry',`<dl class="spec-list">${item.specs.map(([k,v])=>`<div><dt>${k}</dt><dd>${v}</dd></div>`).join('')}</dl>`)}</div>`);
  }

  function categoryPage() {
    const active = U.category(params.get('kat'));
    const groups = {
      uslugi:['Elektrycy','Hydraulicy','Sprzątanie'], remonty:['Zabudowy','Malowanie','Wykończenia'],
      nieruchomosci:['Mieszkania','Domy','Lokale użytkowe'], praca:['Gastronomia','Sprzedaż','Usługi'],
      motoryzacja:['Samochody osobowe','Motocykle','Części'],
    };
    return page(active?.name ?? 'Kategorie i podkategorie',
      `${categoryLinks()}<div class="taxonomy">${(active?[active]:data.categories).map(item=>panel(item.name,`<div class="stack">${textLink('lista','Wszystkie ogłoszenia',{kat:item.id})}
      ${(groups[item.id] ?? []).map(name=>textLink('szukaj',name,{kat:item.id,q:name})).join('')}</div>`)).join('')}</div>`);
  }
  function district() {
    const name = [...data.districts,...data.surroundings].find(value=>value===params.get('miejsce')) ?? 'Mokotów';
    const offers = listings.filter(item=>item.location===name);
    return page(name,`<div class="district-cover"><img src="warszawa.webp" alt="" width="960" height="640"><div><h2>Ogłoszenia w okolicy</h2>${btn('lista','Przeglądaj oferty',{miejsce:name})}</div></div>
      ${section('Oferty w tej lokalizacji',offers.length?grid(offers):empty('Brak lokalnych ofert','Sprawdź pobliskie dzielnice.',btn('lista','Wszystkie oferty')))}
      ${section('Inne lokalizacje',placeLinks([...data.districts,...data.surroundings]))}${U.advert('300x600')}`);
  }
  function mapView() {
    const offers = matches();
    const coords = [[39,47],[27,27],[45,65],[19,49],[68,47],[53,80],[31,65],[16,23],[69,82],[78,60]];
    return page('Ogłoszenia na mapie',`<div class="map-layout"><section class="map" aria-label="Orientacyjna mapa ofert">
     ${offers.map(item=>{const [x,y]=coords[listings.indexOf(item)];return `<a href="${U.route('oferta',{id:item.id})}" class="map-pin" style="--x:${x}%;--y:${y}%" aria-label="${item.title} · ${clean(U.money.format(item.price))}">${U.money.format(item.price)}</a>`;}).join('')}</section>
     ${panel('Oferty na mapie',offers.length?`<ul class="map-feed">${offers.map(item=>`<li>${textLink('oferta',item.title,{id:item.id})}<p class="meta">${item.location}</p></li>`).join('')}</ul>`:empty('Brak wyników','Zmień filtry.',btn('lista','Wszystkie oferty')))}</div>`,{intro:'Mapa schematyczna · przykładowe położenia ofert.',action:btn('lista','Wróć do listy',searchValues(),true)});
  }

  function businessDetail() {
    const entry = companyById(params.get('firma'));
    const item = listings.find(offer=>offer.id===entry.listing);
    return page(entry.title,`<div class="profile-cover">${photo(entry.image,entry.title,true)}</div><div class="two-col">${panel('O firmie',`<p>${entry.specialty}. Obsługa zleceń na terenie Warszawy i okolic.</p>${U.verified.has(item.id)?status('Zweryfikowana firma','ok'):''}<p>${icon('map-pin',18)} ${entry.location}</p>`)}
      ${panel('Kontakt i dostępność',`<p>Poniedziałek–piątek · 9:00–17:00</p><button class="btn primary" data-dialog="contact">Zapytaj o usługę</button>`)}</div>
      ${section('Ogłoszenia firmy',grid([item]))}`,{intro:entry.specialty});
  }
  function boardDetail() {
    const entry = data.jobs[Number(params.get('zlecenie'))] ?? data.jobs[0];
    return page(entry.title,`<div class="two-col">${panel('Zakres prac',`<p>Poszukuję wykonawcy. Proszę o orientacyjną wycenę, przewidywany termin i informację o dojeździe.</p>${textLink('oferta','Przykładowa oferta wykonawcy',{id:entry.listing})}`)}
      ${panel('Budżet i lokalizacja',`<p class="price">${entry.budget}</p><p>${icon('map-pin',18)} ${entry.location}</p><button class="btn primary" data-dialog="contact">Odpowiedz na zlecenie</button>`)}</div>`);
  }
  function article() {
    const index = Number(params.get('artykul'));
    const guide = data.guides[index] ?? data.guides[0];
    return page(guide.title,`<article class="article">${photo(guide.image,'',true)}<p class="meta">${guide.topic}${ads && guide===data.guides[0]?' · artykuł sponsorowany · demo':''}</p>
      <p>${guide.text}</p><h2>Co warto ustalić wcześniej</h2><ul><li>Zakres i miejsce realizacji.</li><li>Termin oraz cenę, w tym koszt dojazdu.</li><li>Sposób kontaktu i potwierdzenie ustaleń.</li></ul>${textLink('poradniki','Więcej poradników')}</article>`);
  }
  const screens = {
    start:home, lista:()=>result('lista'), szukaj:()=>result('szukaj'), ulubione:()=>result('ulubione'), oferta:detail,
    kategorie:categoryPage,dzielnica:district,mapa:mapView, firmy:()=>page('Katalog firm',businessCards(),{intro:'Przedsiębiorcy z Warszawy i okolic.',action:btn('panel-firmy','Panel firmowy',{},true)}),
    firma:businessDetail, zlecenia:()=>page('Giełda zleceń',jobs(),{action:btn('dodaj','Dodaj ogłoszenie')}), zlecenie:boardDetail,
    poradniki:()=>page('Poradniki',guideCards()), artykul:article,
    pomoc:()=>page('Centrum pomocy',`<div class="faq">${[['Jak dodać ogłoszenie?','Podaj tytuł, kategorię i miejsce. Przejrzyj szkic przed wysłaniem.'],['Jak rozpoznać reklamę?','Każda demonstracyjna reklama ma oznaczenie przy kreacji.'],['Gdzie znajdę ulubione?','Otwórz zakładkę Ulubione w nagłówku lub dolnym menu.']].map(([q,a])=>`<details><summary>${q}</summary><p>${a}</p></details>`).join('')}</div>${textLink('kontakt','Skontaktuj się z nami')}`),
    kontakt:()=>page('Kontakt',panel('Napisz do zespołu',U.controls(U.field('Adres e-mail','email','email')+U.select('Temat','temat',['Ogłoszenia','Płatności','Reklama'])+U.textarea('Wiadomość','message')+U.submit('Zobacz podgląd zgłoszenia'),'Zgłoszenie demonstracyjne.'))),
    bledy:()=>page('Błędy i stany puste',`<div class="two-col">${empty('Strona niedostępna','Zweryfikuj adres lub wróć na stronę główną.',btn('start','Strona główna'))}${empty('Brak wyników','Spróbuj zmienić filtry.',btn('lista','Wróć do ogłoszeń'))}</div>`),
  };
  window.WUDMarket = screens;
})();
