import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';

const views = [
  'start', 'lista', 'oferta', 'kategorie', 'dzielnica', 'szukaj', 'mapa', 'firmy', 'firma', 'zlecenia', 'zlecenie',
  'dodaj', 'edytuj', 'logowanie', 'rejestracja', 'konto', 'moje', 'ulubione', 'wiadomosci', 'powiadomienia', 'statystyki', 'panel-firmy',
  'cennik', 'pakiety', 'abonamenty', 'platnosc', 'zamowienia', 'reklamodawca', 'kampania', 'raport-kampanii',
  'poradniki', 'artykul', 'pomoc', 'kontakt', 'admin', 'moderacja', 'admin-reklamy', 'admin-uzytkownicy', 'finanse', 'bledy',
  'komponenty',
];
const keyViews = new Set(['start','lista','oferta','mapa','firmy','dodaj','konto','platnosc','reklamodawca','kampania','admin','komponenty']);
const captures = process.env.WARSAW_DESIGN_FINAL_DIR;
const url = view => `concept-d/index.html?widok=${view}`;

for (const view of views) {
  test(`D · ${view} · 320–1920 px, zasoby i dostępność`, async ({ page, baseURL }) => {
    const errors = [];
    const base = new URL(baseURL);
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', res => { if (!res.ok() && res.status() !== 304) errors.push(`${res.status()} ${res.url()}`); });
    page.on('requestfailed', req => errors.push(req.url()));
    page.on('request', req => {
      const current = new URL(req.url());
      if (current.origin !== base.origin || !current.pathname.startsWith(base.pathname)) errors.push(req.url());
    });
    for (const [width, height] of [[320,844],[390,844],[768,1024],[1280,900],[1920,1080]]) {
      await page.setViewportSize({ width, height });
      const response = await page.goto(url(view));
      expect(response.status()).toBe(200);
      const title = page.getByRole('main').getByRole('heading', { level: 1 });
      await expect(title).toHaveCount(1);
      if (view!=='bledy') await expect(title).not.toHaveText('Błędy i stany puste');
      const layout = await page.evaluate(async () => {
        for (const image of document.images) image.loading = 'eager';
        await Promise.all([...document.images].map(image => image.decode()));
        await document.fonts.ready;
        return { width: document.documentElement.scrollWidth, fonts: [...document.fonts].filter(font=>font.status==='loaded').length };
      });
      expect(layout.width).toBeLessThanOrEqual(width);
      expect(layout.fonts).toBeGreaterThan(0);
      if (width === 390 || (width === 1920 && keyViews.has(view))) {
        const result = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
        expect(result.violations.map(({id,nodes})=>({id,targets:nodes.map(n=>n.target)}))).toEqual([]);
      }
      if (captures && keyViews.has(view) && (width===390 || width===1920)) {
        await mkdir(captures,{recursive:true});
        await page.screenshot({path:join(captures,`d-${view}-${width}.png`),fullPage:view==='start',animations:'disabled',scale:'css'});
      }
    }
    expect(errors).toEqual([]);
  });
}

test('D · wszystkie widoki mają działające wejście z katalogu', async ({page})=>{
  test.setTimeout(60_000);
  await page.setViewportSize({width:390,height:844});
  await page.goto(url('start'));
  await page.getByText('Spis 40 widoków prototypu').click();
  const links = await page.locator('.directory-grid a').evaluateAll(nodes=>nodes.map(node=>node.href));
  expect(links.map(href=>new URL(href).searchParams.get('widok') ?? 'start')).toEqual(views.filter(view=>view!=='komponenty'));
  for (const href of links) {
    const response = await page.goto(href);
    expect(response.status(),href).toBe(200);
    const paths = await page.locator('a[href]').evaluateAll(nodes=>nodes.map(node=>new URL(node.href).pathname));
    expect(paths.every(path=>path.startsWith('/ogloszenia/')),href).toBe(true);
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link',{name:'Przejdź do treści'})).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('main')).toBeFocused();
  }
});

test('D · wyszukiwanie, nawigacja klawiaturą i filtr z ceną', async ({page})=>{
  await page.setViewportSize({width:390,height:844});
  await page.goto(url('start'));
  await page.keyboard.press('Tab');
  await expect(page.getByRole('link',{name:'Przejdź do treści'})).toBeFocused();
  const mega = page.locator('.mega summary');
  await mega.focus();
  await page.keyboard.press('Enter');
  await expect(page.locator('.mega')).toHaveAttribute('open','');
  await page.keyboard.press('Escape');
  await expect(mega).toBeFocused();
  await expect(page.locator('.mega')).not.toHaveAttribute('open','');
  await page.getByRole('searchbox').fill('powislu');
  await page.getByRole('search').getByLabel('Lokalizacja').selectOption({label:'Śródmieście'});
  await page.getByRole('button',{name:'Szukaj',exact:true}).click();
  await expect(page.getByRole('heading',{name:'Wyniki wyszukiwania',level:1})).toBeVisible();
  await expect(page.locator('.listing')).toHaveCount(1);
  const filters=page.getByRole('button',{name:'Filtry'});
  await filters.click();
  const modal=page.getByRole('dialog',{name:'Filtry ogłoszeń'});
  await expect(modal).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(filters).toBeFocused();
  await filters.click();
  await modal.getByLabel('Cena do').fill('3000');
  await modal.getByRole('button',{name:'Pokaż wyniki'}).click();
  await expect(page.getByRole('heading',{name:'Brak pasujących ofert'})).toBeVisible();
});

test('D · galeria, kontakt i ulubione', async ({page})=>{
  await page.goto(url('oferta'));
  await page.getByRole('button',{name:'Zdjęcie 2'}).click();
  await expect(page.locator('#gallery-main img')).toHaveAttribute('src',/kuchnia.webp$/);
  const contact=page.getByRole('button',{name:'Skontaktuj się'});
  await contact.click();
  await expect(page.getByRole('dialog')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(contact).toBeFocused();
  await page.getByRole('button',{name:/Obserwuj:/}).click();
  await page.locator('.head-links').getByRole('link',{name:'Ulubione'}).click();
  await expect(page.locator('.listing')).toHaveCount(1);
  await page.reload();
  await page.getByRole('button',{name:/Obserwuj:/}).click();
  await expect(page.getByRole('heading',{name:'Brak ulubionych'})).toBeVisible();
});

test('D · podgląd formularza oraz brak kampanii bez pustych slotów', async ({page})=>{
  await page.goto(url('start'));
  await expect(page.locator('.slot-970x250')).toBeVisible();
  await page.getByRole('link',{name:'Bez kampanii'}).click();
  await expect(page.locator('.ad-slot')).toHaveCount(0);
  await page.locator('.site-menu').getByRole('link',{name:'Ogłoszenia'}).click();
  await expect(page.locator('.ad-slot')).toHaveCount(0);
  await expect(page.locator('.ad-rail')).toHaveCount(0);
  await page.locator('.head-links').getByRole('link',{name:'Dodaj ogłoszenie'}).click();
  await page.getByLabel('Tytuł').fill('Rower demonstracyjny');
  await page.getByLabel('Cena w PLN').fill('500');
  await page.getByLabel('Opis').fill('Przykład podglądu.');
  await page.getByRole('button',{name:'Przejdź do podglądu'}).click();
  await expect(page.getByRole('dialog',{name:'Podgląd ogłoszenia'})).toContainText('Rower demonstracyjny');
  if (captures) {
    await mkdir(captures,{recursive:true});
    for (const [width,height] of [[1920,1080],[390,844]]) {
      await page.setViewportSize({width,height});
      await page.goto('concept-d/index.html?reklamy=0');
      await page.evaluate(async () => {
        for (const image of document.images) image.loading = 'eager';
        await Promise.all([...document.images].map(image=>image.decode()));
        await document.fonts.ready;
      });
      await page.screenshot({path:join(captures,`d-start-bez-kampanii-${width}.png`),fullPage:true,animations:'disabled'});
    }
  }
});

test('D · oferty na pierwszym ekranie i budżet pierwszego wejścia', async ({page})=>{
  await page.addInitScript(()=>{
      window.layoutScore=0;
      new PerformanceObserver(entries=>{
        for (const entry of entries.getEntries()) if (!entry.hadRecentInput) window.layoutScore+=entry.value;
      }).observe({type:'layout-shift',buffered:true});
  });
  for (const [width,height] of [[390,844],[1920,1080]]) {
    await page.setViewportSize({width,height});
    await page.goto(url('start'));
    await page.evaluate(()=>document.fonts.ready);
    await expect(page.locator('.listing').first()).toBeInViewport({ratio:.2});
    const result = await page.evaluate(async ()=>{
      await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
      return { bytes:performance.getEntriesByType('resource').reduce((n,r)=>n+r.encodedBodySize,0), cls:window.layoutScore };
    });
    console.log(`Koncepcja D ${width}px: ${result.bytes} B zasobów, CLS ${result.cls.toFixed(3)}`);
    expect(result.bytes).toBeLessThan(800_000);
    expect(result.cls).toBeLessThan(.1);
  }
});

test('D · kontrast głównych par tokenów', () => {
  const relativeLuminance = rgb => rgb.match(/../g).map(hex => parseInt(hex,16)/255)
    .map(component=>component<=.04045 ? component/12.92 : ((component+.055)/1.055)**2.4)
    .reduce((sum,value,index)=>sum+value*[.2126,.7152,.0722][index],0);
  for (const [fg,bg] of [['10233f','ffffff'],['10233f','f4f6f9'],['2458e6','ffffff'],['dc263d','ffffff'],
    ['46566d','ffffff'],['146c44','e9f6ef'],['74510d','fff2d6'],['a22538','fcebf0']]) {
    const values=[relativeLuminance(fg),relativeLuminance(bg)];
    expect((Math.max(...values)+.05)/(Math.min(...values)+.05),fg+'/'+bg).toBeGreaterThanOrEqual(4.5);
  }
});
