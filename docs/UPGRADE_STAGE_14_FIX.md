# Aktualizacja do Etapu 14 FIX na AZ.pl

Warszawa używa dedykowanej bazy i podkatalogu `/ogloszenia/`. Pierwszy docelowy profil Ostrołęki działa w katalogu głównym z własną bazą, `APP_KEY`, sesjami, ustawieniami i przestrzenią mediów. Pakiet wymaga PHP 8.4 i MySQL 8.0 lub 8.4. Kod, vendor i zasoby są częścią wydania.

| Punkt startu | SQL |
|---|---|
| Nowa instalacja Warszawy | `sql/install.sql` |
| Nowa instalacja Ostrołęki | `sql/install-ostroleka.sql` |
| Warszawa z Etapu 13.3 | `sql/upgrade-13-3-to-14-fix.sql` |
| Istniejący profil Etapu 14 | `sql/upgrade-14-to-14-fix.sql` na bazie tego profilu |

1. Sprawdź sumę archiwum i pliki wewnętrzne według `SHA256SUMS`. Sprawdź wersję i profil bazy w `migrations` oraz `portal_installation`.
2. W zaplanowanym oknie zatrzymaj publiczne zapisy i zadania CRON. Z phpMyAdmin wyeksportuj spójną kopię bazy ze strukturą i danymi. Przez FTPS pobierz kopię konfiguracji oraz katalogów publicznych, prywatnych i mediów. Szyfruj kopie i trzymaj klucz z dala od katalogu WWW.
3. Na kopii przećwicz import jednego właściwego pliku SQL i sprawdź liczbę migracji, nazwę profilu, przykładową ofertę i sumy dokumentów. Podczas właściwej aktualizacji importuj ten sam plik do właściwej bazy. DDL MySQL zatwierdza osobno instrukcje. Po przerwanym imporcie przywróć kopię, a po diagnozie wykonaj ponowną próbę.
4. Przez FTPS zaktualizuj aplikację w katalogu prywatnym i publiczne pliki startowe z katalogiem `build`. Zachowaj istniejący `.env`, media oraz prywatne `storage/app/private`. W profilu Warszawy aktualizuj wyłącznie podkatalog `/ogloszenia/`.
5. Otwórz kontrolę HTTPS, nagłówki, formularz pomocy, administrację z 2FA, zasoby i zgodność rozliczeń. Sprawdź, czy stare pliki cache konfiguracji zostały usunięte z `bootstrap/cache`. Wznów CRON oraz zapis dopiero po gotowości aplikacji. Rzeczywiste integracje pozostają wyłączone do osobnych odbiorów.

Przy wycofaniu przywróć razem bazę, kod i odpowiadające im konfigurację oraz media. Plan migracji istniejącej produkcyjnej strony Xostroleka.pl jest osobnym zadaniem wdrożeniowym.

[Instalacja](ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md) · [Kopie](BACKUP_AND_RECOVERY.md) · [Diagnostyka](HOSTING_DIAGNOSTICS.md)
