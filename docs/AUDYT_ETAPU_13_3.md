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

Laravel zaktualizowano do oficjalnego wydania 13.46.0 z poprawkami bezpieczeństwa i zweryfikowano identyfikator źródłowy w pliku blokady. Dwa zakresy metadanych Packagist, `PKSA-4hy6-m98j-dz9f` i `PKSA-8qx3-n5y5-vvnd`, są szersze od odpowiadających im zakresów w GitHub Advisory Database. Pierwszy biuletyn podaje poprawkę dla linii 13 od 13.27.0, a drugi dotyczy starszych linii do 12.1.1. Kontrola Composer w GitHub Actions zachowuje swoją bramkę. [Laravel 13.46.0](https://github.com/laravel/framework/releases/tag/v13.46.0) · [GHSA-5wcm-3v2w-8362](https://github.com/advisories/GHSA-5wcm-3v2w-8362) · [GHSA-78fx-h6xr-vch4](https://github.com/advisories/GHSA-78fx-h6xr-vch4)

Weryfikacja obejmuje pełny przebieg Etapu 13, instalację i aktualizacje w MySQL 8.0 i 8.4 oraz zrzuty A–D. Dane prezentacyjne, konta testowe i statystyki demonstracyjne pozostają w oddzielnej bazie Cloud. Konfiguracja wyglądu jest przechowywana w katalogu prywatnym. Aktualizacja plików z Etapu 13 do 13.3 korzysta z istniejącego schematu.

| Pomiary czystej instalacji | Zasoby strony startowej | CLS |
| --- | ---: | ---: |
| 390 px | 200&nbsp;553 B | 0,002 |
| 1440 px | 319&nbsp;086 B | 0,000 |

Wyniki są pomiarem ścieżki instalacyjnej pod lokalnym Apache TLS. W galerii demonstracyjnej sprawdzono 63 widoki, w tym stronę główną od 320 do 2560 px przy powiększeniu 100%. Przeglądarka załadowała zdjęcia, logo, CSS, fonty i JavaScript bez odnotowanego błędu zasobów. Dla strony głównej CLS wyniósł maksymalnie 0,00245, a LCP wyniósł 348–456 ms w lokalnej sieci. Axe nie wykrył naruszeń w skanowanych widokach startowych przy 320, 390 i 1440 px. [Raport przeglądarkowy](../artifacts/stage13-3/raport.json)

Miejsce testowej reklamy rezerwuje wysokość kreacji, informacji o reklamie i obramowania przed rozpoczęciem emisji. Test porównuje wysokość przed emisją i po niej przy pięciu szerokościach. Krytyczne fonty są pobierane z wyprzedzeniem. Gdy zasób przychodzi po rozpoczęciu wyświetlania, przeglądarka może zachować krój zastępczy do kolejnej nawigacji, co stabilizuje pozycje treści.

Pomiar bazy na milionie zdarzeń zachował identyczne agregaty po retencji i po odbudowie. Test przeniósł 500&nbsp;000 zdarzeń do archiwum i pozostawił 500&nbsp;000 w warstwie aktywnej.
