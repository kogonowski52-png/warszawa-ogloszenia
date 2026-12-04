import { open, readdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';

const directory = join(process.argv[2] ?? 'test-results-stage12', 'advertising-gallery');
const titles = [
    'Strona główna bez reklam', 'Publiczna oferta reklamowa', 'Oferta na telefonie 320 px', 'Kalendarz dostępności',
    'Kalendarz na tablecie', 'Kreator kampanii', 'Harmonogram kampanii', 'Przesyłanie kreacji', 'Podgląd kreacji',
    'Checkout z operatorem testowym', 'Moderacja materiału', 'Strona główna z reklamami', 'Wyniki z kartą natywną',
    'Karta natywna na telefonie', 'Reklama w kategorii', 'Reklama lokalizacji', 'Reklama mobilna 390 px',
    'Reklama mobilna 320 px', 'Administracja powierzchni', 'Raport administratora', 'Panel finansowy',
    'Panel reklamodawcy', 'Panel reklamodawcy na telefonie', 'Raport kampanii', 'Generator statycznego banera',
    'Raport sprzedaży reklam', 'Briefy artykułów sponsorowanych',
];
const files = (await readdir(directory)).filter(filename => /^\d{2}-[a-z0-9-]+-\d+\.png$/.test(filename)).sort();
if (files.length !== titles.length || files.some((filename, index) => Number(filename.slice(0, 2)) !== index + 1)) {
    throw new Error('Zrzuty przeglądarkowe Etapu 12 są niekompletne.');
}
const cards = await Promise.all(files.map(async (file, index) => {
    const png = await open(join(directory, file));
    const header = Buffer.alloc(24);
    try {
        await png.read(header, 0, 24, 0);
    } finally {
        await png.close();
    }
    const width = header.readUInt32BE(16);
    const height = header.readUInt32BE(20);
    const expected = Number(file.match(/-(\d+)\.png$/)[1]);
    if (header.toString('ascii', 12, 16) !== 'IHDR' || width !== expected || height < 600) {
        throw new Error(file + ' ma nieprawidłowy nagłówek lub wymiary.');
    }
    return '<figure><a href="' + file + '"><img loading="lazy" src="' + file + '" alt="' + titles[index]
        + '"></a><figcaption>' + titles[index] + '</figcaption><div>' + width + ' × ' + height
        + ' px <a download href="' + file + '">Pobierz PNG</a></div></figure>';
}));
await writeFile(join(directory, 'index.html'), '<!doctype html>\n'
    + '<html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">\n'
    + '<title>Warszawa Usługi · Etap 12</title>\n'
    + '<style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7fb;color:#142942;max-width:1380px;margin:auto;padding:20px}'
    + 'main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,310px),1fr));gap:16px}'
    + 'figure{margin:0;padding:12px;background:white;border:1px solid #d5e0ee;border-radius:12px}'
    + 'img{width:100%;height:220px;object-fit:cover;object-position:top;border:1px solid #d5e0ee;border-radius:8px}'
    + 'figcaption{font-weight:750;margin:8px 0 2px}a{color:#1743ba}figure a[download]{margin-left:1em}</style>\n'
    + '<h1>Warszawa Usługi · System reklamowy</h1>\n'
    + '<p>Pełne zrzuty z Chromium z instalacji Apache i MySQL w podkatalogu /ogloszenia/. Kampanie i zakupy pochodzą z bazy testowej.</p>\n'
    + '<main>' + cards.join('\n') + '</main>\n</html>\n');
