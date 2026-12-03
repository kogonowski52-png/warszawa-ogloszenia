import { readdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';

const folder = join(process.argv[2] ?? 'test-results-stage09', 'gallery');
const titles = [
    'Giełda zleceń', 'Lista zleceń', 'Szczegóły zlecenia', 'Kreator', 'Formularz ogrodzenia',
    'Dopasowania firmy', 'Oferta wykonawcy', 'Kosztorys', 'Porównanie ofert', 'Negocjacje',
    'Wybór wykonawcy', 'Panel klienta', 'Panel biznesowy', 'Statystyki', 'Moderacja', 'Zarządzanie kredytami',
    'Porównanie na telefonie', 'Giełda na telefonie', 'Szczegóły na telefonie',
];
const files = (await readdir(folder)).filter(name => /^\d{2}-[a-z0-9-]+\.png$/.test(name)).sort();
if (files.length !== titles.length || files.some((name, index) => Number(name.slice(0, 2)) !== index + 1)) {
    throw new Error('Brakuje zrzutów ekranu z przebiegu przeglądarkowego.');
}
const tiles = files.map((file, index) => '<figure><a href="' + file + '"><img loading="lazy" src="' + file + '" alt="' + titles[index]
    + '"><figcaption>' + titles[index] + '</figcaption></a><a download href="' + file + '">Pobierz PNG</a></figure>').join('\n');
await writeFile(join(folder, 'index.html'), '<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    + '<title>Giełda zleceń · galeria Etapu 09</title><style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f6f9;color:#10233f;max-width:1400px;margin:auto;padding:20px}'
    + 'main{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))}figure{background:white;margin:0;border:1px solid #d8e0ec;border-radius:10px;overflow:hidden;padding:12px}'
    + 'img{width:100%;height:190px;object-fit:cover;object-position:top;border:1px solid #d8e0ec}a{color:#1943ba}figcaption{font-weight:750;padding-block:6px}</style>'
    + '<h1>Warszawa Usługi · Etap 09</h1><p>Chromium, Apache i MySQL. Konta, zdjęcia i treści pochodzą z izolowanego przebiegu QA.</p><main>'
    + tiles + '</main></html>\n');
