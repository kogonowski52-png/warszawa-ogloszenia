# Instalacja w katalogu głównym i podkatalogu

Paczka zawiera ten sam kod Laravel i skompilowane zasoby dla obu profili. Przygotuj dla każdej instalacji osobnego użytkownika MySQL, bazę, APP_KEY, konto operatora, cache, pocztę i pliki prywatne. Na AZ.pl do wgrania plików służy FTPS, a do importu bazy phpMyAdmin.

| Profil | Pliki publiczne z paczki | Docelowe położenie | Import |
|---|---|---|---|
| Xostroleka.pl | Zawartość `public_html/ogloszenia/`, łącznie z ukrytym `.htaccess` | Katalog główny domeny | `sql/install-ostroleka.sql` |
| Warszawa Usługi | Zawartość `public_html/ogloszenia/` | Katalog `ogloszenia/` pod katalogiem głównym | `sql/install.sql` |

Umieść katalog `warszawa-private` obok katalogu głównego domeny. Nazwa katalogu utrzymuje zgodność z dotychczasową paczką. Przy dwóch domenach dopilnuj, żeby oba front controllery korzystały z różnych katalogów prywatnych. Gdy struktura konta wymaga innej nazwy, w skopiowanym pliku uruchomieniowym ustaw ścieżkę do tej instalacji zgodnie z [instrukcją AZ.pl](INSTALLATION_AZ_PL.md). Dla Warszawy wgraj pliki publiczne wyłącznie do `ogloszenia/`.

W pliku prywatnym `.env` ustaw `PORTAL_PROFILE=ostroleka` i `APP_URL=https://xostroleka.pl` albo `PORTAL_PROFILE=warszawa` i `APP_URL=https://warszawa-uslugi.pl/ogloszenia`. Nazwa domyślna jest częścią profilu. Przy korzystaniu ze starszego przykładu `.env` usuń wartość `APP_NAME` odziedziczoną z drugiego portalu lub ustaw właściwą markę. Pozostaw `ASSET_URL` puste dla plików obsługiwanych przez ten sam host. Pliki `public/hot`, środowiskowe cache PHP, sekrety i dane demonstracyjne pozostają poza paczką. Po imporcie zweryfikuj dostęp do HTML, CSS, plików WebP, fontów i logowania przez HTTPS. Weryfikację ścieżek prywatnych i separacji instalacji opisuje [architektura](MULTI_INSTALLATION_ARCHITECTURE.md).

Skonfiguruj krótki prywatny CRON zgodnie z instrukcją instalacji i odrębnie dla każdego profilu. Płatności produkcyjne, KSeF i AdSense LIVE wymagają osobnych decyzji wdrożeniowych.
