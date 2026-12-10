# Warsaw Marketplace Premium 2.0

Etap 13.2 rozpoczyna się od akceptacji kierunku wizualnego. Trzy warianty działają na aplikacji Laravel Etapu 13, w odrębnych ścieżkach i na wspólnej bazie demonstracyjnej. Kod podglądu nie uczestniczy w tworzeniu instalatora AZ.pl.

| Wariant | Kierunek |
|---|---|
| A · Metropolitan Premium | Granat, warszawska panorama, duży nagłówek szeryfowy i spokojny układ ofert. |
| B · Marketplace Pro | Kobalt, wyszukiwanie i kategorie na pierwszym planie, gęstszy widok ogłoszeń. |
| C · Business & Local | Zieleń, realizacje firm i zlecenia na pierwszym planie, bezpośrednia ścieżka do wykonawcy. |

Koncepcje mają własny nagłówek, stopkę, stronę główną i karty. Wyniki, filtry, sortowanie, galeria, logowanie i pozostałe działania są obsługiwane przez istniejące trasy aplikacji. Widoki poza trzema ekranami do akceptacji korzystają z obecnej koncepcji D.

Fotografie z katalogów `public/design` i `demo/photos` powstały w ImageGen na potrzeby podglądu. `nearby.webp` pochodzi z istniejącego repozytorium i wykorzystuje wcześniej przygotowany materiał projektu. Manrope i Playfair Display są lokalne. [Pochodzenie wcześniejszych zdjęć i licencje fontów](../../docs/DESIGN_SYSTEM.md)

## Dane podglądu

Baza `wu_premium_review` zawiera 500 ogłoszeń, 31 różnych zdjęć ogłoszeń, 100 firm z projektami w portfolio, 100 zleceń i 300 opinii. Zawiera też promocje, trzy własne kampanie demonstracyjne, 20 okresów abonamentowych, przykładową rozmowę i syntetyczne dane raportowe. Publiczne widoki są oznaczone jako demonstracyjne. Seeder akceptuje pustą, prywatną bazę podglądową w trybie `local` i wymaga wyłączonych płatności oraz AdSense.

## Uruchomienie w Codex Cloud

1. Zainstaluj zależności projektu i zbuduj Vite w katalogu `portal/`. Użyj przygotowanego dla Etapu 13 obrazu `wu-stage03-php:verify` z PHP 8.4 i Apache.
2. Utwórz nowy katalog roboczy w `/workspace/scratch`. Złóż prywatny podgląd poleceniem `bash prototypes/premium-2/preview/assemble.sh "$work/release"`. Skrypt tworzy trzy niezależne punkty wejścia w `public_html/ogloszenia/premium/`. Przypisz je do jednej izolowanej bazy MySQL.
3. W prywatnym katalogu `$work/release/warszawa-private` przygotuj lokalny `.env` z osobnym kluczem aplikacji i połączeniem do bazy `wu_premium_review`. Ustaw `APP_URL` na origin HTTPS podglądu z końcówką `/ogloszenia/premium`, `APP_ENV=local`, `APP_DEBUG=false`, `PORTAL_INDEX=false`, `FINANCE_MODE=DISABLED`, `FINANCE_LIVE_APPROVED=false`, `FINANCE_KSEF_PRODUCTION_APPROVED=false`, `PORTAL_ADSENSE_TEST=false`, `PORTAL_ADSENSE_LIVE_APPROVED=false`, `PORTAL_ADVERTISING=true` oraz `PORTAL_AD_SALES=false`. Użyj bezpiecznych cookies.
4. W kontenerze PHP połączonym z prywatną siecią MySQL wykonaj `php artisan migrate --seed --force`. Zamontuj `prototypes/premium-2/demo` jako `/fixture` i `prototypes/concept-d/cards` jako `/demo-archive`. Z prywatnego katalogu aplikacji uruchom `php /fixture/seed.php`, kierując standardowe wyjście do prywatnego pliku kont z trybem `0600`. Wynik liczenia rekordów i ścieżka przykładowego ogłoszenia trafiają na standardowe wyjście błędów.
5. Uruchom prywatny kontener Apache `wu-premium-review` z złożonym katalogiem zamontowanym jako `/release` i dynamiczną konfiguracją hosta oraz HTTPS używaną w podglądzie Etapu 13. Na jego wirtualnym hoście użyj `SetEnvIf Request_URI "^/" HTTPS=on` i `RequestHeader set Host` z originu aktualnego podglądu. Przekierowanie do bramki obsłuży dotychczasowy port podglądu.
6. Gdy portal Etapu 13 na porcie 3000 działa, ustaw `PREVIEW_ORIGIN` i `PREVIEW_PORT` zgodnie z konfiguracją Cloud. Wywołaj `bash prototypes/premium-2/preview/attach.sh /ścieżka/do/prywatnego/site.conf`. Skrypt dołącza trasę `/ogloszenia/premium/` i kontroluje podstawowy podgląd Etapu 13 oraz strony wariantów.

Testy i zrzuty uruchamia `node prototypes/premium-2/preview/capture.mjs` ze zmiennymi `PREMIUM_URL` i `PREMIUM_DETAIL`. Pierwsza wskazuje adres HTTPS zakończony `/ogloszenia/premium/`. Druga zawiera ścieżkę przykładowego ogłoszenia w postaci `oferta/ULID/slug`. `PREMIUM_CAPTURE_DIR` określa katalog zrzutów. W lokalnym środowisku testowym można przekazać odcisk SPKI certyfikatu przez `PREMIUM_CERT_PIN`. [Galeria i wyniki](../../artifacts/premium-2/README.md)
