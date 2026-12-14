# Podgląd demonstracyjny Etapu 14

Przygotuj sieć Docker z bazami `wu14_warszawa` i `wu14_ostroleka` oraz oddzielnymi użytkownikami. Umieść dwa prywatne pliki środowiskowe `warszawa.env` i `ostroleka.env` w katalogu wskazanym przez `STAGE14_LAB`. Ustaw `APP_ENV=local`, oddzielne klucze, nazwy baz, `PORTAL_PROFILE` i adresy HTTPS dla prób. Lokalne adresy skryptu to port 4481 z `/ogloszenia/` i port 4482 w katalogu głównym. Przygotuj parę `tls/localhost.crt` i `tls/localhost.key` z adresem SAN `127.0.0.1` wyłącznie dla prób lokalnych.

Po zainstalowaniu zależności Composer i npm uruchom `STAGE14_SEED=1 bash scripts/stage14-preview.sh` z ustawionym `STAGE14_LAB`. Pierwszy zapis generuje hasła i klucze TOTP w plikach z uprawnieniami 600 w katalogu prywatnym podglądu. Kolejne uruchomienia używają bieżących baz, aktualizują zasoby oraz czyszczą cache. Skrypt wypisuje diagnostykę bez danych dostępowych.

Aby przygotować backendy dla aktywnego podglądu właściciela, ustaw `STAGE14_ORIGIN` z konfiguracji Cloud HTTP Preview oraz `STAGE14_DB_HOST` na nazwę serwera MySQL unikatową w obu sieciach Dockera. Reverse proxy przypisuje `/ogloszenia/` do `wu14-warszawa-preview` i `/` do `wu14-ostroleka-preview`. Zachowaj dokładną ścieżkę zasobów. Terminacja TLS odbywa się w usłudze podglądu. Porty lokalne służą do niezależnego pomiaru i Playwright.

Prywatną galerię można odtworzyć przez skrypt `scripts/stage14-gallery.mjs`, podając `STAGE14_GALLERY`, oba adresy HTTPS i ścieżki plików `STAGE14_WARSAW_ACCOUNTS` i `STAGE14_OSTROLEKA_ACCOUNTS`. Przy lokalnym certyfikacie podaj jego odcisk SPKI w `STAGE14_TLS_PIN`. Środowisko demonstracyjne wyłącza produkcyjny checkout, KSeF i AdSense LIVE. Wiadomości demonstracyjne używają transportu w pamięci, a test SMTP używa oddzielnego środowiska CI. [Instalacja produkcyjna](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md)

Etap 14 FIX stosuje tę samą instrukcję odświeżenia. Podgląd używa dotychczasowych baz demonstracyjnych i kont. Nowe tabele są dodawane przez migrację uruchamianą przed włączeniem aktualnych tras. Galeria FIX i obiegi z testowym SMTP korzystają z odrębnych baz przygotowywanych przez `scripts/stage14-ci-gallery.sh`.
