# Audyt Etapu 13.3 · Warszawa Usługi Premium

Punktem wyjścia jest Etap 13 z commitu `312929f48e0bac54dcf0f9465821bb1bcf784919`. Przebudowa jest w Draft PR #13 na gałęzi `etap-13-3-redesign-final`. [Draft PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13) · [Kontrole PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13/checks)

## Porównanie z projektem

| Fragment | Implementacja i uzasadnienie |
| --- | --- |
| Nagłówek | Granatowy pasek nad jasnym rzędem nawigacji, osobny znak architektury, skróty z rzeczywistymi licznikami, złote dodawanie ogłoszenia. Przy szerokości projektu mieszczą się oba przyciski publikacji |
| Hero | Pełnoszeroka, wieczorna panorama z Pałacem Kultury i Nauki. Szeryfowy tytuł, złota nazwa miasta, jasna wyszukiwarka, skróty i boczne statystyki. Treść liczb odpowiada publikacjom testowej bazy |
| Oferty i kampanie | Fotograficzne kafelki, rząd zdjęć ofert obok granatowego banera, ceny oraz lokalizacja i data. Czytelny rozmiar tekstu i dłuższe tytuły zwiększają wysokość części kart. Oznaczenie promocji korzysta z uprawnień emisji |
| Firmy i zlecenia | Oba bloki są obok siebie na szerokim ekranie. Nazwy, portfolio, budżety, daty i oceny odpowiadają rekordom demonstracyjnym. Na telefonie bloki układają się jeden pod drugim |
| Dzielnice i stopka | Osiem ilustrowanych kafelków, pasek korzyści i granatowa stopka. Wersja demonstracyjna pokazuje dodatkową powierzchnię kampanii własnej i rozwijaną sekcję branżową. Linki prawne i społecznościowe są zależne od konfiguracji |
| Telefon | Kompaktowy nagłówek, przewijany rząd kategorii, niższe poziomy siatki kart i stała dolna nawigacja. Przy 320 px oferty są w jednej kolumnie |

Przy odbiorze otwarto zrzuty desktopowe w rozmiarze projektu oraz widoki mobilne i wybrane podstrony. Karty dzielnic są oznaczonymi ilustracjami inspirowanymi lokalizacjami. Zawartość portalu jest renderowana z komponentów HTML i Blade. [Zrzut 1200 px](../artifacts/stage13-3/start-1200.jpg) · [Galeria](../artifacts/stage13-3/README.md)

## Podgląd, zasoby i bezpieczeństwo

Port 3000 obsługuje Laravel Etapu 13.3 pod `/ogloszenia/`. Pierwotne nieprawidłowe adresy zasobów wynikały z terminacji HTTPS w proxy i przekazywania hosta wewnętrznego do Apache. Właścicielski podgląd ustawia host i `HTTPS=on` na wejściu aplikacji. Laravel zachowuje kontrolę zaufanego hosta i generuje ścieżki pod `/ogloszenia/`.

Wejście Cloud z rzeczywistej przeglądarki zarejestrowało sześć odpowiedzi dokumentów HTTP 200 oraz jedno przekierowanie gościa do logowania. Zasoby uzyskały HTTP 200 dla sześciu żądań CSS, sześciu żądań skryptów, 18 żądań fontów i 101 żądań obrazów. Po optymalizacji osobna kontrola wejścia proxy potwierdziła poprawne MIME dla CSS, skryptu, czterech fontów WOFF2, czterech SVG i 70 wariantów WebP. Dodatkowe kontrole Chromium i axe uruchomiono w odizolowanej instancji Apache z TLS. Bezpośrednie wyjście środowiska do adresu właścicielskiego otrzymuje 403 na etapie CONNECT. [Podgląd Cloud](https://400f1c2a6c4081918142d6607b1862a0--3000--preview.chatgpt.site/ogloszenia/) · [Raport przeglądarkowy](../artifacts/stage13-3/raport.json)

Produkcję opisuje oddzielna instrukcja AZ.pl. Pliki z kompilacji Vite znajdują się w `public_html/ogloszenia/build`. Pakiet obejmuje kod i konfigurację prywatną poza katalogiem publicznym. AdSense LIVE, produkcyjne płatności, automatyczne obciążenia i KSeF pozostają w trybie wyłączonym w podglądzie. Nowe ustawienia wyglądu mają ograniczone wartości, zapis po potwierdzeniu tożsamości i zdarzenie audytu. [Konfiguracja](DESIGN_PREMIUM_FINAL.md) · [Instalacja AZ.pl](INSTALLATION_AZ_PL.md)

Skrypt uruchomienia został sprawdzony z rozpakowanym ZIP-em i nową bazą MySQL 8.4. Odtworzył 500 ogłoszeń, 100 firm, 100 zleceń i 300 opinii. Konto administratora wymaga TOTP. Dane logowania znajdują się w pliku dostępnym tylko właścicielowi środowiska. Rejestrację sprawdzono na odrębnej instalacji testowej z pocztą SMTP i dokumentami testowymi. [Zrzuty rejestracji](../artifacts/stage13-3/README.md#rejestracja-z-instalacji-testowej)

## Zależności i regresja

Pierwsze kontrole wykazały przekroczenie limitu 350 kB dla instalacji bez danych przy 1440 px. Odchudzono warianty WebP panoramy, kategorii i dzielnic oraz zastosowano szeryfowy krój z zakresem znaków używanym w interfejsie. Test zachowuje pierwotny limit 350&nbsp;000 bajtów i CLS poniżej 0,1. Audyt Composer doprowadził do aktualizacji Carbon do 3.15.2 oraz Guzzle do 8.6.5 z PSR-7 w wersji 3.6.1. [Wydanie Carbon](https://github.com/briannesbitt/Carbon/releases/tag/3.15.2) · [Wydanie Guzzle](https://github.com/guzzle/guzzle/releases/tag/8.6.5)

Laravel zaktualizowano do oficjalnego wydania 13.46.0 z poprawkami bezpieczeństwa. W pierwotnym przebiegu Composer zgłosił dwa zbyt szerokie zakresy Packagist. Zgłoszenie zamknięto 10 grudnia 2026 r. W dniu odbioru 12 grudnia metadane Packagist zwracały poniższe zakresy. [Laravel 13.46.0](https://github.com/laravel/framework/releases/tag/v13.46.0) · [Zgłoszenie Packagist #2042](https://github.com/composer/packagist/issues/2042) · [Metadane Packagist](https://repo.packagist.org/p2/laravel/framework.json)

| Biuletyn | Poprawiony zakres Packagist |
| --- | --- |
| `PKSA-4hy6-m98j-dz9f` | `>=12.45.0,<12.68.0` lub `>=13.0.0,<13.27.0` |
| `PKSA-8qx3-n5y5-vvnd` | `<10.48.29`, `>=11.0.0,<11.44.1` lub `>=12.0.0,<12.1.1` |

Lokalny Composer wyczyścił cache. Cloud zwrócił 403 na połączeniu do API `packagist.org`. Ponowiony przebieg GitHub Actions wykonał `composer audit --locked` w świeżym kontenerze i zaliczył ten krok na Laravel 13.46.0. Odbiór korzysta z tego samego `composer.lock` oraz obowiązkowego audytu. [Próba 2 kontroli Fundament Laravel](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/runs/48576986667/attempts/2)

Weryfikacja obejmuje pełny przebieg Etapu 13, instalację i aktualizacje w MySQL 8.0 i 8.4 oraz zrzuty A–D. Dane prezentacyjne, konta testowe i statystyki demonstracyjne pozostają w oddzielnej bazie Cloud. Konfiguracja wyglądu jest przechowywana w katalogu prywatnym. Aktualizacja plików z Etapu 13 do 13.3 korzysta z istniejącego schematu.

| Pomiary czystej instalacji | Zasoby strony startowej | CLS |
| --- | ---: | ---: |
| 390 px | 200&nbsp;553 B | 0,002 |
| 1440 px | 319&nbsp;086 B | 0,000 |

Wyniki są pomiarem ścieżki instalacyjnej pod lokalnym Apache TLS. W galerii demonstracyjnej sprawdzono 63 widoki, w tym stronę główną od 320 do 2560 px przy powiększeniu 100%. Przeglądarka załadowała zdjęcia, logo, CSS, fonty i JavaScript bez odnotowanego błędu zasobów. Dla strony głównej CLS wyniósł maksymalnie 0,00245, a LCP wyniósł 348–456 ms w lokalnej sieci. Axe nie wykrył naruszeń w skanowanych widokach startowych przy 320, 390 i 1440 px. [Raport przeglądarkowy](../artifacts/stage13-3/raport.json)

Miejsce testowej reklamy rezerwuje wysokość kreacji, informacji o reklamie i obramowania przed rozpoczęciem emisji. Test porównuje wysokość przed emisją i po niej przy pięciu szerokościach. Krytyczne fonty są pobierane z wyprzedzeniem. Gdy zasób przychodzi po rozpoczęciu wyświetlania, przeglądarka może zachować krój zastępczy do kolejnej nawigacji, co stabilizuje pozycje treści.

Pomiar bazy na milionie zdarzeń zachował identyczne agregaty po retencji i po odbudowie. Test przeniósł 500&nbsp;000 zdarzeń do archiwum i pozostawił 500&nbsp;000 w warstwie aktywnej.

## Kontrola końcowa 12 grudnia 2026

- Ujednolicono przełączenie nagłówka i nawigacji dolnej przy 700 px. Przy 701–1023 px menu główne zajmuje osobny rząd. Na szerszych ekranach grupy nagłówka zawijają się zgodnie z ilością miejsca, co uwzględnia różne metryki fontów. Wzmocniono też jasną warstwę pod podpisami na zdjęciach firm.
- Playwright wykonał 24 sprawdzenia szerokości od 320 do 1481 px na instalacji demonstracyjnej i czystej. Układ mieścił się w szerokości okna, a elementy nagłówka mieściły się w jego kontenerze. Dwa testy regresji odtwarzają problemy z nawigacją i szerokością na pierwotnym ZIP-ie. Przy 1171 px dodatkowo sprawdzono zawijanie nagłówka z krojem zastępczym i zwiększonym odstępem między literami.
- Wykonano 98 sprawdzeń odnośników i 12 prób interakcji. Sprawdzono megamenu i powrót fokusu, formularz wyszukiwania, nawigację mobilną oraz przejścia do kreatorów. Liczniki hero pokazały 500 ogłoszeń, 100 firm i 100 zleceń, a wskaźniki wiadomości i powiadomień odpowiadały wartościom z API konta.
- Kategoria bez ofert pokazała stan pusty i odnośnik do dodania ogłoszenia. Na świeżej bazie strona pokazała zerowe liczniki kategorii, ukryła panel statystyk hero oraz wyrenderowała stany puste ogłoszeń, firm i zleceń. W tych próbach zasoby załadowały się bez błędów, a axe nie zgłosił naruszeń w skanowanych widokach startowych.
- Przeszło 17 testów Playwright na czystej instalacji. Przy 390 px zasoby strony głównej zajęły 200&nbsp;588 B, a przy 1440 px 319&nbsp;121 B. W obu pomiarach CLS wyniósł 0,000.

Paczka instalacyjna zawiera wbudowane zasoby Vite, `install.sql` i sumy kontrolne. Próba odtworzenia uruchomiła ZIP z `stage13-3-preview.sh` na odrębnej bazie MySQL 8.4. Po podmianie zasobów podgląd Cloud zwrócił HTTP 200 dla CSS, skryptu, czterech fontów WOFF2, czterech SVG i 22 obrazów WebP odczytanych z zasobów strony głównej. SQL z Etapu 12 służy wyłącznie do aktualizacji bazy z tamtego etapu. Przejście z działającego Etapu 13 na tę wersję obejmuje podmianę plików. [Kontrole i artefakty Draft PR #13](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/13/checks) · [Galeria końcowa](../artifacts/stage13-3/README.md#odbiór-końcowy)
