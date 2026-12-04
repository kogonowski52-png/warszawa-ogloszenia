import { readdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';

const directory = join(process.argv[2] ?? 'test-results-stage11', 'monetization-gallery');
const titles = [
  'Cennik w 1920 px', 'Cennik na telefonie', 'Porównanie abonamentów', 'Porównanie abonamentów na tablecie',
  'Cennik promocji', 'Koszyk z promocją', 'Płatność testowa za promocję', 'Promowane ogłoszenie na stronie głównej',
  'Wyniki promocji', 'Aktywny Premium', 'Wizytówka po wygaśnięciu Premium', 'Business po zakupie kolejnego okresu',
  'Pakiety i historia', 'Przydział administratora', 'Zamówienie po pełnym zwrocie',
  'Raport abonamentów', 'Weryfikacja agregatów', 'Rejestr promocji', 'Cennik w 320 px',
  'Pakiety publikacji', 'Pakiety kontaktów i odpowiedzi', 'Zakup abonamentu', 'Promowana firma w katalogu', 'Pulpit finansowy',
];
const files = (await readdir(directory)).filter(filename => /^\d{2}-[a-z0-9-]+\.png$/.test(filename)).sort();
if (files.length !== titles.length || files.some((filename, index) => Number(filename.slice(0, 2)) !== index + 1)) {
  throw new Error('Zrzuty przeglądarkowe Etapu 11 są niekompletne.');
}
await writeFile(join(directory, 'index.html'), `<!doctype html>
<html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Warszawa Usługi · Etap 11</title>
<style>
  body{font:16px/1.5 system-ui,sans-serif;background:#f4f7fb;color:#142942;max-width:1380px;margin:auto;padding:20px}
  main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,310px),1fr));gap:16px}
  figure{margin:0;padding:12px;background:white;border:1px solid #d5e0ee;border-radius:12px}
  img{width:100%;height:220px;object-fit:cover;object-position:top;border:1px solid #d5e0ee;border-radius:8px}
  figcaption{font-weight:750;margin:8px 0 2px}a{color:#1743ba}
</style>
<h1>Warszawa Usługi · Pakiety, abonamenty i promocja</h1>
<p>Pełne zrzuty z Chromium z portalu zainstalowanego w /ogloszenia/ na Apache i MySQL. Transakcje i konta są syntetyczne.</p>
<main>${files.map((file, i) => `<figure><a href="${file}"><img loading="lazy" src="${file}" alt="${titles[i]}"></a><figcaption>${titles[i]}</figcaption><a download href="${file}">Pobierz PNG</a></figure>`).join('\n')}</main>
</html>\n`);
