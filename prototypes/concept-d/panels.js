(() => {
  const U = window.WUD;
  const { data, icon, link, btn, textLink, page, panel, controls, field, select, textarea, submit, table, status, metric, scoreChart, empty, params, clean, listings } = U;
  const demo = 'Podgląd demonstracyjny.';
  const groupLinks = {
    konto: 'Konto', 'panel-firmy':'Konto', reklamodawca:'Sprzedaż i reklama', admin:'Administracja',
  };
  const nav = (area, active) => `<nav class="workspace-nav" aria-label="Nawigacja panelu">${U.viewGroups[groupLinks[area]].map(([key,title])=>`<a href="${U.route(key)}"${active===key?' aria-current="page"':''}>${title}</a>`).join('')}</nav>`;
  const workspace = (area,active,title,content,options={}) => page(title,`<div class="workspace">${nav(area,active)}<div class="workspace-main">${content}</div></div>`,options);
  const metrics = (...items) => `<div class="metrics">${items.map(row=>metric(...row)).join('')}</div>`;
  const ct = data.categories.map(item=>[item.id,item.name]);
  const preferred = listings[0];
  const rows = listings.slice(0,4).map((item,i)=>[link('oferta',item.title,{id:item.id}),status(i===1?'W moderacji':'Aktywne',i===1?'warn':'ok'),U.date(item),textLink('edytuj','Edytuj',{id:item.id})]);
  const listingTable = () => table('Moje ogłoszenia',['Ogłoszenie','Status','Data','Działanie'],rows);

  function listingForm(edit) {
    const item = edit ? listings.find(i=>i.id===params.get('id')) ?? preferred : null;
    const steps = `<ol class="steps"><li aria-current="step">Oferta</li><li>Zdjęcia</li><li>Podgląd</li></ol>`;
    return page(edit?'Edytuj ogłoszenie':'Dodaj ogłoszenie',`<div class="edit-layout">${panel('Informacje o ogłoszeniu',steps+
      controls(field('Tytuł','title','text',item?.title)+select('Kategoria','category',ct,item?.category)+select('Lokalizacja','place',[...data.districts,...data.surroundings],item?.location)+
      field('Cena w PLN','price','number',item?.price)+textarea('Opis','description',item?.description)+
      `<label class="field upload"><span>Zdjęcia oferty</span><input type="file" accept="image/*" multiple><small>Podgląd pola wyboru plików. Zdjęcia pozostają lokalnie.</small></label>`+submit('Przejdź do podglądu'),demo,'draft'))}
      ${panel('Dobra oferta', '<ul class="bullets"><li>Podaj konkretną nazwę i cenę.</li><li>Dodaj wyraźne zdjęcie.</li><li>Wskaż dzielnicę, w której można odebrać rzecz lub skorzystać z usługi.</li></ul>')}</div>`);
  }

  function auth(register) {
    return page(register?'Załóż konto':'Zaloguj się',`<div class="auth">${panel(register?'Dane konta':'Dane logowania',`
      <p class="notice">Podgląd formularza. Użyj danych przykładowych.</p>
      ${controls((register?field('Nazwa wyświetlana','name'):'')+field('Adres e-mail','email','email')+field('Hasło demonstracyjne','password','password')+
       (register?'<label class="check"><input type="checkbox" required> Akceptuję warunki demonstracji</label>':'')+submit(register?'Zobacz podgląd konta':'Przejdź do panelu'),demo,'konto')}
       ${register?textLink('logowanie','Mam już konto'):textLink('rejestracja','Załóż konto')}`)}</div>`);
  }

  function pricing(view) {
    const content = {
      cennik: ['Cennik', [['Publikacja podstawowa','0 zł','Dodaj lokalne ogłoszenie.'], ['Promowanie','od 19 zł','Wyróżnij ofertę na liście.'], ['Konto firmowe','od 89 zł / mies.','Prowadź profil i wyróżniaj usługi.']]],
      pakiety: ['Pakiety promowania',[['Start','19 zł','Wyróżnienie oferty na 7 dni.'],['Zasięg','39 zł','Wyróżnienie i odświeżenie przez 14 dni.'],['Premium','69 zł','Promocja w kategorii przez 30 dni.']]],
      abonamenty:['Abonamenty firmowe',[['Lokalny','89 zł / mies.','Profil i 10 aktywnych ofert.'],['Rozwój','149 zł / mies.','Profil i 30 ofert, 2 promowania.'],['Partner','249 zł / mies.','Profil Premium i pakiet ekspozycji.']]],
    }[view];
    return page(content[0],`<div class="plan-grid">${content[1].map(([label,price,description],i)=>`<article class="plan ${i===1?'plan-featured':''}"><h2>${label}</h2><p class="detail-price">${price}</p><p>${description}</p>${btn(i===0&&view==='cennik'?'dodaj':'platnosc','Wybierz opcję',{plan:label},i!==1)}</article>`).join('')}</div>`,{intro:'Kwoty demonstracyjne w PLN.'});
  }

  const campaignRows = () => table('Kampanie',['Kampania','Format','Status','Wyniki'],[
    ['Meble na wymiar z Warszawy','970 × 250',status('W emisji','ok'),textLink('raport-kampanii','Raport')],
    ['Kwiaty na wyjątkowy dzień','300 × 600',status('Sprawdzenie','warn'),textLink('kampania','Podgląd')],
  ]);
  const adsPanel = (key,title,content,options) => workspace('reklamodawca',key,title,content,options);
  const adminPanel = (key,title,content,options) => workspace('admin',key,title,content,options);
  const accountPanel = (key,title,content,options) => workspace('konto',key,title,content,options);
  const charts = (title='Wyświetlenia · ostatnie 7 dni') => scoreChart(title,[['Pon',28],['Wt',46],['Śr',35],['Czw',63],['Pt',76],['Sob',92],['Nd',71]]);
  const handler = (label,code='preview') => `<button class="btn secondary" type="button" data-dialog="${code}">${label}</button>`;
  const screens = {
    dodaj:()=>listingForm(false), edytuj:()=>listingForm(true), logowanie:()=>auth(false), rejestracja:()=>auth(true),
    konto:()=>accountPanel('konto','Panel użytkownika',`${metrics(['Ogłoszenia','4','3 aktywne'],['Obserwowane',String(window.WUDState.favorites.size)],['Rozmowy','2','1 nowa'])}
      ${panel('Ostatnia aktywność',listingTable())}`,{action:btn('dodaj','Dodaj ogłoszenie')}),
    moje:()=>accountPanel('moje','Moje ogłoszenia',panel('Wszystkie ogłoszenia',listingTable()),{action:btn('dodaj','Dodaj ogłoszenie')}),
    wiadomosci:()=>accountPanel('wiadomosci','Wiadomości',`<div class="message-layout">${panel('Rozmowy',`<div class="stack">${textLink('wiadomosci','Pracownia Lokali',{watek:'lokale'})}${textLink('wiadomosci','Prąd Lokalnie',{watek:'prad'})}</div>`)}
      ${panel(params.get('watek')==='prad'?'Prąd Lokalnie':'Pracownia Lokali',`<p class="bubble">${params.get('watek')==='prad'?'Możemy umówić wizytę w czwartek.':'Dzień dobry, ogłoszenie jest aktualne.'}</p>${controls(textarea('Odpowiedź','message')+submit('Podgląd odpowiedzi'),demo,'message')}`)}</div>`),
    powiadomienia:()=>accountPanel('powiadomienia','Powiadomienia',panel('Ostatnie zdarzenia',table('Powiadomienia',['Zdarzenie','Data','Szczegóły'],[
      ['Ogłoszenie przyjęte do moderacji','2 gru 2026',textLink('moje','Zobacz ogłoszenia')],
      ['Nowa wiadomość','1 gru 2026',textLink('wiadomosci','Otwórz rozmowy')],
    ]))),
    statystyki:()=>accountPanel('statystyki','Statystyki ogłoszeń',`${metrics(['Wyświetlenia','411'],['Kontakty','19'],['Obserwowania','8'])}${charts()}`,{intro:'Przykładowe dane z ostatnich 7 dni.'}),
    'panel-firmy':()=>workspace('panel-firmy','panel-firmy','Panel firmowy',`${metrics(['Aktywne oferty','3'],['Zapytania','5'],['Wyświetlenia profilu','284'])}
      ${panel('Warsztat Rzeczy','<p>Stolarstwo i zabudowy na wymiar · Piaseczno</p>'+btn('firma','Podgląd profilu',{firma:'warsztat-rzeczy'},true))}${panel('Oferty firmy',listingTable())}`,{action:btn('abonamenty','Abonamenty',{},true)}),
    cennik:()=>pricing('cennik'),pakiety:()=>pricing('pakiety'),abonamenty:()=>pricing('abonamenty'),
    platnosc:()=>{const plans={'Start':'19 zł','Zasięg':'39 zł','Premium':'69 zł','Lokalny':'89 zł','Rozwój':'149 zł','Partner':'249 zł'};const name=Object.hasOwn(plans,params.get('plan'))?params.get('plan'):'Start';return page('Koszyk i płatność',`<div class="two-col">
      ${panel('Dane i metoda płatności',controls(field('Przykładowy adres e-mail','email','email')+select('Metoda','method',['BLIK','Szybki przelew','Karta'])+submit('Podgląd zamówienia'),demo,'order'))}
      ${panel('Podsumowanie',`<p>Pakiet ${clean(name)}</p><p class="detail-price">${plans[name]}</p><p class="notice">Tryb demonstracyjny. Brak przekierowania do operatora.</p>`)}</div>`);},
    zamowienia:()=>accountPanel('zamowienia','Historia zamówień',panel('Zamówienia',table('Zamówienia',['Numer','Produkt','Kwota','Status'],[['DEM-2026-041','Promowanie Start','19 zł',status('Opłacone · demo','ok')],['DEM-2026-052','Promowanie Zasięg','39 zł',status('Oczekujące','warn')]])),{action:btn('pakiety','Zobacz pakiety',{},true)}),
    reklamodawca:()=>adsPanel('reklamodawca','Panel reklamodawcy',`${metrics(['W emisji','1'],['Wyświetlenia','3 420'],['Kliknięcia','72'])}${panel('Kampanie',campaignRows())}`,{action:btn('kampania','Utwórz kampanię')}),
    kampania:()=>adsPanel('kampania','Kreator kampanii',`<div class="two-col">${panel('Ustawienia emisji',controls(field('Nazwa kampanii','name')+select('Format','format',['970 × 250','728 × 90','300 × 250','336 × 280','300 × 600','320 × 100','Natywna'])+select('Lokalizacja','place',['Warszawa',...data.districts])+field('Początek emisji','start','date')+field('Koniec emisji','end','date')+field('Budżet w PLN','budget','number')+submit('Podgląd kampanii'),demo,'campaign'))}
      ${panel('Kreacja',`<p>Materiały czekają na zatwierdzenie po zapisaniu kampanii.</p>${U.advert('300x250') || '<p>Brak aktywnego pakietu reklam.</p>'}`)}</div>`),
    'raport-kampanii':()=>adsPanel('raport-kampanii','Raport kampanii',`${metrics(['Wyświetlenia','3 420'],['Kliknięcia','72'],['CTR','2,11%'])}${charts('Rozkład kliknięć w tygodniu · skala porównawcza')}`,{intro:'Meble na wymiar z Warszawy · przykładowe dane.'}),
    admin:()=>adminPanel('admin','Panel administracyjny',`${metrics(['Ogłoszenia do moderacji','12'],['Aktywne kampanie','3'],['Przychód przykładowy','3 820 zł'])}${charts('Aktywność portalu · dane demo')}
      ${panel('Wymaga decyzji',`<div class="stack">${textLink('moderacja','Ogłoszenia do moderacji')}${textLink('admin-reklamy','Kampanie do sprawdzenia')}${textLink('finanse','Rozliczenia')}</div>`)}`),
    moderacja:()=>adminPanel('moderacja','Moderacja ogłoszeń',panel('Kolejka',table('Kolejka moderacji',['Ogłoszenie','Zgłoszenie','Stan','Działanie'],[
      ['Jasne mieszkanie na Powiślu','Nowe ogłoszenie',status('Do oceny','warn'),handler('Sprawdź','moderate')],
      ['Rower miejski, 7 biegów','Zgłoszone ogłoszenie',status('Do oceny','warn'),handler('Sprawdź','moderate')],
    ]))),
    'admin-reklamy':()=>adminPanel('admin-reklamy','Zarządzanie reklamami',`${panel('Kampanie',campaignRows())}${panel('Sterowanie emisją',handler('Podgląd decyzji o emisji','moderate'))}`),
    'admin-uzytkownicy':()=>adminPanel('admin-uzytkownicy','Zarządzanie użytkownikami',panel('Konta demonstracyjne',table('Konta',['Nazwa','Typ','Stan','Działanie'],[
      ['Pracownia Lokali','Firma',status('Aktywne','ok'),handler('Szczegóły','moderate')],
      ['Przykładowe konto','Prywatne',status('Do weryfikacji','warn'),handler('Szczegóły','moderate')],
    ]))),
    finanse:()=>adminPanel('finanse','Raporty finansowe administratora',`${metrics(['Rozliczone','3 820 zł'],['Oczekujące','279 zł'],['Zwroty','39 zł'])}
      ${panel('Ostatnie pozycje',table('Pozycje finansowe',['Identyfikator','Kwota','Księgowanie'],[['DEM-2026-041','19 zł',status('Rozliczone','ok')],['DEM-2026-052','39 zł',status('Oczekujące','warn')]]))}`,{intro:'Widok demonstracyjny rozliczeń.'}),
  };

  function library() {
    const swatches = [['Granat','10233F'],['Niebieski','2458E6'],['Czerwień','DC263D'],['Tło','F4F6F9'],['Biel','FFFFFF'],['Sukces','146C44'],['Ostrzeżenie','74510D'],['Błąd','A22538']];
    return page('Biblioteka komponentów',`<div class="library">
      ${panel('Kolory i układ',`<ul class="swatches">${swatches.map(([name,color])=>`<li><span style="--swatch:#${color}"></span><strong>${name}</strong><code>#${color}</code></li>`).join('')}</ul><p>Manrope · odstępy 4, 8, 12, 16, 24, 32, 48 px · kontener do 1320 px</p>`)}
      ${panel('Typografia, przyciski i ikony',`<p class="sample-head">Ogłoszenia z Warszawy</p><p>Treść podstawowa · Infografika i ceny w PLN.</p>
      <div class="action-row">${btn('lista','Główna akcja')}${btn('lista','Drugorzędna',{},true)}<button class="btn secondary" disabled>Nieaktywna</button>
      ${handler('Otwórz modal')}${handler('Pokaż powiadomienie','notice')}${handler('Pokaż filtry','filters')}</div>
      <div class="action-row">${['search','map-pin','heart','chat','building','car','sliders','arrow'].map(name=>icon(name)).join('')}</div>`)}
      ${panel('Formularze i stany',controls(field('Tytuł','title')+select('Kategoria','category',ct)+textarea('Opis','body')+submit('Podgląd'),demo)+
      `<div class="states"><p class="notice">Zmiany gotowe do podglądu.</p><p class="notice error">Podaj poprawny adres e-mail.</p><div class="skeleton" role="status" aria-label="Ładowanie wyników"><span></span><span></span><span></span></div></div>`)}
      ${panel('Karty kategorii ofert',U.grid(['mieszkanie-powisle','elektryk-mokotow','samochod-ochota','praca-w-kwiaciarni','aparat-bezlusterkowy'].map(id=>listings.find(item=>item.id===id))))}
      ${panel('Nawigacja i administracja',`<div class="action-row">${textLink('kategorie','Megamenu kategorii')}${textLink('lista','Lista z paginacją')}${textLink('admin','Panel administracyjny')}${textLink('bledy','Stany puste')}</div>${listingTable()}${charts()}`)}
      ${panel('Komponenty reklamowe',`<div class="ad-gallery">${['970x250','728x90','300x250','336x280','300x600','320x100','native'].map(format=>`<section class="ad-sample"><h3>${format.replace('x',' × ')}</h3>${U.advert(format) || '<p>Brak kampanii</p>'}</section>`).join('')}</div>`)}
    </div>`);
  }
  window.WUDPanels = {...screens, komponenty:library};
})();
