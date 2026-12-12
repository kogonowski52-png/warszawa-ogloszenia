# Warszawa Usługi Premium

Etap 13.3 wdraża zaakceptowany projekt na gałęzi `etap-13-3-redesign-final` opartej na commicie `312929f48e0bac54dcf0f9465821bb1bcf784919`. Korzysta z tras i danych aplikacji Laravel Etapu 13. [Draft PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13)

## Strona główna

- Granatowy pasek nad jasnym nagłówkiem, logo z konturem warszawskiej architektury, rozwijane kategorie, skróty do konta i działania publikacji.
- Panorama Warszawy o zmierzchu, szeryfowy tytuł ze złotym wyróżnieniem, formularz katalogu i wyszukiwania prowadzące do rzeczywistych wyników. Statystyki obejmują publiczne ogłoszenia, opublikowane firmy i aktywne zlecenia. Panel pojawia się po opublikowaniu danych.
- Rząd dziesięciu kategorii ze zdjęciami, karty z cenami i ulubionymi, sąsiadujący baner oraz wspólny rząd firm i zleceń. Sekcja ofert korzysta z aktywnych promocji i bieżących publikacji. Oceny firm pochodzą z ich opublikowanych opinii.
- Osiem dzielnic z odnośnikami i licznikami, dodatkowe katalogi w rozwijanej sekcji, pasek korzyści i granatowa stopka. Dane kontaktowe, zaakceptowane dokumenty prawne i media społecznościowe pojawiają się po skonfigurowaniu.

## Współdzielony styl

| Obszar | Zastosowanie |
| --- | --- |
| Kolory | `--navy` `#08182d` dla marki i nawigacji, `--gold-light` `#f0cb82` jako akcent, `--gold-ink` `#82510e` dla cen i tekstu na jasnym tle, `--canvas` `#f7f8fa` dla zawartości |
| Typografia | Manrope dla UI. Warszawa Serif dla hero i tekstów marketingowych. Warszawa Serif to lekki wariant Playfair Display z polskimi znakami i stałą grubością 760. Oba kroje są lokalne i mają dołączone licencje OFL |
| Siatka | Kontener do 1600 px, płynne marginesy, pełnoszerokie hero. Przy 701–1023 px menu główne ma osobny rząd. Od 700 px w dół działa dolna nawigacja, formularz i karty zmieniają układ, a kategorie przewijają się w swoim rzędzie |
| Komponenty | `x-layouts.public`, `x-layouts.account`, `x-layouts.admin`, `x-ui.button`, `x-ui.field`, `x-ui.icon`, `x-ui.empty`, `x-market.card` i istniejące komponenty branżowe |
| Styl | `portal/resources/css/premium.css` i wspólne style katalogu, wyszukiwania, firm, zleceń, komunikacji i finansów |
| Interakcje | Blade dla dokumentów i formularzy, Alpine CSP dla szuflad i dialogów, Vite dla lokalnych zasobów. Obrazy pod ekranem są doczytywane wraz z przewijaniem |

Komponenty konta i administratora zachowują uprawnienia, potwierdzanie tożsamości, nawigację modułów, tabele, filtry, raporty i stany puste. Galeria ogłoszenia korzysta z wariantów obrazu odpowiedniej rozdzielczości oraz istniejącego podglądu pełnoekranowego.

## Ustawienia i emisja

W panelu **Administracja → Wygląd portalu** użytkownik z uprawnieniem `admin.settings` może wybrać udostępniony wariant logo lub hero, edytować teksty, popularne wyszukiwania, kategorie i dzielnice oraz włączać i porządkować sekcje. Dodatkowe pola obejmują liczbę kart, baner i stopkę. Zapis wymaga potwierdzenia tożsamości i trafia do dziennika audytu. Pola są renderowane jako tekst, grafiki mają listę dostępnych wariantów, a odnośniki społecznościowe wymagają HTTPS.

Konfiguracja zapisuje się atomowo w `storage/app/private/premium-appearance.json`. Ten plik należy uwzględnić w kopii katalogu prywatnego. Wariant domyślny jest dostępny po świeżej instalacji. Wdrożenie 13 → 13.3 korzysta z tego samego schematu MySQL.

Baner biznesowy stanowi wariant treści własnej powierzchni `home-side`. Mechanizm Etapu 13 rozstrzyga kampanię, uprawnienia emisji i AdSense przed użyciem banera własnego. Pozostałe powierzchnie współdzielą renderowanie reklam. Ustawienia zgód i warunki uruchomienia integracji opisuje dokumentacja Etapu 13. [AdSense](ADSENSE.md) · [CMP](CMP.md)

## Grafiki i dane

Własne logo poziome, wersja jednobarwna na ciemnym tle, znak favicon, SVG oraz ikony 192 i 512 px są w `portal/public/assets/premium/`. Panorama, zdjęcia koncepcyjne kategorii i kompaktowy kadr marketingowy są materiałami przygotowanymi na potrzeby projektu. Karty dzielnic korzystają z oznaczonych ilustracji przygotowanych według charakteru poszczególnych miejsc. Licencje fontów znajdują się w `portal/resources/fonts/`.

Podgląd korzysta z danych przygotowanych w `prototypes/premium-2/demo/`. Zawiera 500 ogłoszeń, 100 firm, 100 zleceń, 300 opinii, przykładowe portfolio, wiadomości, aktywne promocje, abonamenty i kampanie własne ze statystykami. Seeder sprawdza tryb aplikacji, nazwę i stan bazy oraz ustawienia integracji. Dane i pliki poświadczeń powstają wyłącznie w izolowanym podglądzie.

## Uruchomienie i weryfikacja podglądu

`stage13-3-preview.sh` uruchamia instalacyjny ZIP na Apache, korzystając z osobnej sieci i bazy MySQL 8.4. Na Cloud podaj origin z **Edit Environment → HTTP Previews** i port wskazany w tej konfiguracji. Przy już działającym podglądzie użyj istniejącego portu i zachowaj bazę oraz pliki mediów. Poniższe polecenie uruchamia nową, izolowaną instancję.

```bash
export PREMIUM_FINAL_ORIGIN='https://host-z-ustawien--3000--preview.chatgpt.site'
export PREMIUM_FINAL_PORT=3000
bash scripts/stage13-3-preview.sh /sciezka/do/zweryfikowanej-paczki.zip
```

W podglądzie `APP_URL` jest adresem HTTPS zakończonym `/ogloszenia`. Apache ustawia właściwy host i `HTTPS=on` po terminacji TLS w Cloud. `ASSET_URL` korzysta z wartości domyślnej. Publiczny katalog aplikacji to `public_html/ogloszenia`. Vite ładuje produkcyjny manifest z `build/manifest.json`. Zasoby statyczne pozostają dostępne bez przekazywania ich do Laravel. Przy ponownym składaniu podglądu należy usunąć znacznik Vite `public/hot`, wyczyścić cache Laravel i sprawdzić, czy użytkownik Apache może odczytać wszystkie zasoby.

Apache i MySQL uruchamiają się z polityką `unless-stopped`. Skrypt wypisuje nazwy kontenerów i lokalizację pliku kont. Po wznowieniu środowiska użyj tego samego portu i tych kontenerów. Dane MySQL pozostają w wolumenie, a pliki prywatne i media w katalogu roboczym skryptu.

Uruchom Playwright z adresem HTTPS podglądu i prywatną ścieżką pliku kont. Dla lokalnego Apache użyj SPKI jego certyfikatu testowego. Po stronie repozytorium pozostają zrzuty, adresy ścieżek i wyniki pomiarów.

```bash
export PREMIUM_FINAL_URL="$PREMIUM_FINAL_ORIGIN/ogloszenia/"
export PREMIUM_FINAL_ACCOUNTS='/prywatny/katalog/konta-testowe.txt'
export PREMIUM_FINAL_GALLERY='/katalog/wynikowy'
node scripts/stage13-3-gallery.mjs
```

Standardowy pakiet AZ.pl pozostaje zbudowany dla osobnych katalogów publicznych i prywatnych. Instalacja lub aktualizacja plików przez FTP/FTPS nie wymaga uruchamiania narzędzi frontendowych na hostingu. [Instalacja AZ.pl](INSTALLATION_AZ_PL.md) · [Galeria](../artifacts/stage13-3/README.md)
