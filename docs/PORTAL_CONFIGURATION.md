# Konfiguracja instalacji

`PORTAL_PROFILE` wybiera profil bazowy `warszawa` albo `ostroleka`. Klasa `InstallationProfile` udostępnia typowane dane marki, położenie, odmiany nazwy miasta, origin i ścieżkę bazową. Laravel pobiera adres z `APP_URL`. Host z tej wartości ogranicza zaufane domeny. Apache przekazuje aplikacji rzeczywisty schemat i host w konfiguracji serwera.

| Wartość | Konfiguracja | Zastosowanie |
| --- | --- | --- |
| Tożsamość bazowa | `PORTAL_PROFILE`, opcjonalna nazwa z `APP_NAME` | Tytuły, logo, favicon, maile, opisy i punkty odniesienia map |
| Origin i ścieżka | `APP_URL` w prywatnym pliku `.env` | Zaufany host, generowanie URL poza żądaniem HTTP i ścieżka sesji |
| Sesje | Nazwa profilu, osobny `APP_KEY` i baza | Ciastko host-only, filtrowanie ścieżki, szyfrowane sesje |
| SMTP i dane operatora | Nastawy prywatne i istniejące wersje danych sprzedawcy | Wysyłka, dokumenty i faktury |
| Płatności, KSeF i AdSense | Prywatne flagi akceptacji i stan modułów w bazie | Integracje produkcyjne startują w trybie wyłączonym |

Końcówkę OAuth wyznacza origin instalacji. Certyfikat i zaufane nagłówki ustawia serwer. Katalog prywatny jest równoległy do katalogu dokumentów. Domyślna waluta to PLN, język to polski, a daty są wyświetlane w `Europe/Warsaw`. Te wartości odpowiadają obecnym rozliczeniom, formularzom i tłumaczeniom. [Instalacja](INSTALLATION_AZ_PL.md) · [Profile portalu](PORTAL_PROFILES.md)
