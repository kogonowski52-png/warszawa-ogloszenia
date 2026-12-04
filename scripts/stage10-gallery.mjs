import { readdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';

const directory = join(process.argv[2] ?? 'test-results-stage10', 'finance-gallery');
const titles = [
  'Sklep portalu', 'Koszyk z ceną serwerową', 'Dane zamówienia', 'Wybór operatora płatności', 'Oczekiwanie na płatność',
  'Zrealizowane zamówienie', 'Historia zakupów', 'Faktura testowa PDF', 'Rozliczenia firmy', 'Pulpit finansowy administratora',
  'Zarządzanie produktami', 'Kupony', 'Zwroty', 'KSeF', 'Uzgadnianie transakcji', 'Raporty', 'Sklep na telefonie',
  'Zamówienie na tablecie', 'Zamówienie na telefonie',
];
const files = (await readdir(directory)).filter(filename => /^\d{2}-[a-z0-9-]+\.(png|pdf)$/.test(filename)).sort();
if (files.length !== titles.length || files.some((filename, index) => Number(filename.slice(0, 2)) !== index + 1)) {
  throw new Error('Zrzuty przeglądarkowe lub faktura PDF są niekompletne.');
}
const tiles = files.map((filename, index) => {
  const title = titles[index];
  const preview = filename.endsWith('.png')
    ? `<a href="${filename}"><img loading="lazy" src="${filename}" alt="${title}"></a>`
    : `<object data="${filename}" type="application/pdf" aria-label="${title}"><a href="${filename}">Otwórz fakturę PDF</a></object>`;
  return `<figure>${preview}<figcaption>${title}</figcaption><a download href="${filename}">Pobierz plik</a></figure>`;
}).join('\n');
await writeFile(join(directory, 'index.html'), `<!doctype html>
<html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Warszawa Usługi · Etap 10</title>
<style>
  body{font:16px/1.5 system-ui,sans-serif;background:#f4f6f9;color:#10233f;max-width:1380px;margin:auto;padding:20px}
  main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,310px),1fr));gap:16px}
  figure{margin:0;padding:12px;background:white;border:1px solid #d8e0ec;border-radius:12px}
  img,object{width:100%;height:220px;object-fit:cover;object-position:top;border:1px solid #d8e0ec;border-radius:8px}
  figcaption{font-weight:750;margin:8px 0 2px}a{color:#1743ba}
</style>
<h1>Warszawa Usługi · Płatności i rozliczenia</h1>
<p>Widoki z rzeczywistego przebiegu Chromium na Apache i MySQL. Zamówienia i dane nabywców są syntetyczne. Fakturę wygenerował portal.</p>
<main>${tiles}</main>
</html>\n`);
