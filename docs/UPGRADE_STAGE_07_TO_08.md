# Aktualizacja z Etapu 07 do 08 przez FTPS i phpMyAdmin

Wymagana jest działająca instalacja z migracją `2026_12_02_000007_create_communications`, MySQL 8.0+ oraz paczka Etapu 08 z tego samego przebiegu, co plik `sql/upgrade-07-to-08.sql`. Paczka zawiera także `install.sql` przeznaczony dla nowej, pustej bazy.

1. Wypróbuj procedurę na kopii bazy i odrębnym podkatalogu testowym. Wykonaj diagnostykę PHP 8.4 oraz połączenia z MySQL i sprawdź wolne miejsce.
2. Włącz tryb serwisowy dla samego `/ogloszenia/` według instrukcji wdrożenia. Wstrzymaj CRON portalu w panelu AZ.pl i zaczekaj na zakończenie trwających żądań. Zachowaj bieżącą regułę blokowania `cron-5min.php` przez HTTP.
3. Wyeksportuj bazę w phpMyAdmin. Pobierz przez FTPS kopię plików publicznych, prywatnego katalogu aplikacji wraz z `.env` i `storage` oraz istniejącego katalogu `media`. Sprawdź, czy kopie można otworzyć. Porównaj SHA-256 paczki.
4. W phpMyAdmin wybierz bazę portalu i zaimportuj `sql/upgrade-07-to-08.sql` jeden raz kontem z uprawnieniami do zmiany struktury. Upewnij się, że import zakończył się bez błędów i nowa migracja jest w tabeli `migrations`. DDL MySQL wykonuje niejawne zatwierdzenia. Przy przerwanym imporcie przywróć kopię przed ponowieniem.
5. Wgraj przez FTPS zbudowane zasoby i nowe pliki aplikacji zgodnie z układem ZIP. Zachowaj `.env`, `APP_KEY`, konfigurację SMTP, map, dane w `storage`, zdjęcia w `media` i pliki strony głównej domeny. Użyj dostarczonych plików `.htaccess` podkatalogu po sprawdzeniu lokalnych ustawień.
6. Sprawdź logowanie, dostęp administratora, starsze wiadomości z załącznikami, wyszukiwarkę, katalog firm, utworzenie szkicu i brak publicznego dostępu do plików prywatnych. Włącz CRON i zdejmij tryb serwisowy po kontroli.
7. W razie konieczności przywróć razem bazę i pliki z tej samej kopii podczas trybu serwisowego. Uwzględnij dane zapisane już po aktualizacji przed przywróceniem.

Starsza karta rejestrowa pozostaje powiązana z kontem. Przedsiębiorca sam tworzy szkic i zgłasza go do moderacji. Istniejące rozmowy o ogłoszeniach pozostają w skrzynkach swoich uczestników. Na starszych instalacjach zastosuj po kolei instrukcje przejścia przez brakujące etapy.

[Instalacja na AZ.pl](INSTALLATION_AZ_PL.md) · [Diagnostyka](HOSTING_DIAGNOSTICS.md) · [Mapa](MAP_INTEGRATION.md) · [SMTP](SMTP_CONFIGURATION.md)
