# Odtworzenie podglądu Etapu 15

Pracuj na gałęzi etap-15-cms-portal-redakcyjny z Draft PR #16. Profil Ostrołęka działa w katalogu głównym. Warszawa działa w podkatalogu /ogloszenia/. Brama Cloud kieruje żądania do dwóch instancji Apache z niezależnymi bazami, kluczami, mediami i sesjami.

1. Zainstaluj zależności npm w katalogu głównym i w portal. Zbuduj obraz PHP 8.4 z Apache i Composerem.
2. Zainstaluj zależności Composer według composer.lock. W Cloud użyj zaufanego pakietu certyfikatów środowiska przekazanego przez COMPOSER_CAFILE.
3. Ustaw STAGE15_PREVIEW_ORIGIN na właścicielski adres HTTPS przypisany w Cloud do portu bramy. Skrypt domyślnie używa portu 3000.
4. Uruchom skrypt. Na pustym środowisku utworzy testowy MySQL 8.4 i Mailpit, a następnie uruchomi obie instalacje. Prywatne pliki znajdziesz w .stage15-preview. Ponowne uruchomienie w tym samym katalogu zachowuje demonstracyjne bazy i konta.

```bash
npm ci
npm --prefix portal ci
docker build -t wu-stage03-php:verify deployment/apache
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD/portal:/app" \
  -v /etc/ssl/certs/ca-certificates.crt:/tmp/portal-ca.crt:ro \
  -e COMPOSER_HOME=/tmp/wu-composer -e COMPOSER_CAFILE=/tmp/portal-ca.crt \
  -w /app wu-stage03-php:verify composer install --prefer-dist --no-interaction
STAGE15_PREVIEW_ORIGIN="$CLOUD_OWNER_PREVIEW_URL" bash scripts/stage15-preview.sh
```

Skrypt wypisuje adresy aktualności. Dane kont CMS, w tym klucz TOTP, zapisuje z uprawnieniami 0600. Dane marketplace przygotowują istniejące generatory demonstracyjne. Redakcyjne rekordy w podglądzie noszą etykietę materiału demonstracyjnego. Testy odbiorowe tworzą dodatkowe, krótkotrwałe stanowiska z tests-portal/fixtures/cms.php i oddzielną bramką testową.

Każdy podgląd ma osobny katalog prywatny. Przeglądarka korzysta z HTTPS Cloud i właściwego prefiksu zasobów. Mailpit przechwytuje pocztę demonstracyjną w sieci stanowiska. Konfiguracja wyłącza indeksowanie, sprzedaż reklam, AdSense, płatności i produkcyjny KSeF. Do instalacji AZ.pl użyj osobno ZIP i właściwego pliku SQL bez danych demonstracyjnych.

[Architektura CMS](CMS_ARCHITECTURE.md) · [Paczka i aktualizacja](UPGRADE_STAGE_14_1_TO_15.md)
