# Aktualizacja Etapu 08 do Etapu 09 na AZ.pl

Sprawdź wersję PHP 8.4, MySQL 8.0.16 lub nowszą, uprawnienia phpMyAdmin, wolne miejsce i działanie diagnostyki. Pobierz paczkę i plik `upgrade-08-to-09.sql` z tego samego przebiegu CI. Sprawdź SHA-256 archiwum zgodnie z `SHA256SUMS`. Przygotuj odrębną kopię bazy do próbnego importu.

1. Wstrzymaj zapisy i prywatne zadania CRON dla portalu. Zapisz osobno stronę główną, publiczny podkatalog `ogloszenia`, katalog prywatny i konfigurację harmonogramu.
2. Zrób pełny eksport bazy w phpMyAdmin w UTF-8. Pobierz także bieżący `.env`, klucz aplikacji i prywatną przestrzeń zdjęć. Zachowaj niezmieniony `APP_KEY`.
3. Przez phpMyAdmin zaimportuj **upgrade-08-to-09.sql** do istniejącej bazy Etapu 08. DDL MySQL zatwierdza część poleceń niezależnie. Po błędzie sprawdź eksport i przywróć zestaw sprzed operacji przed ponowną próbą.
4. Wgraj pliki wydania przez FTPS do właściwych katalogów. Zachowaj `.env` i dane `storage`. Wgraj nowe zasoby przed podmianą plików startowych. Oczyść wygenerowany cache konfiguracji lub widoków w katalogu prywatnym, jeśli pozostał z wcześniejszej wersji.
5. Zweryfikuj dane etapu 08, logowanie, `/ogloszenia/zlecenia/`, moderatora, powiadomienia i prywatne zdjęcia. Sprawdź publiczną blokadę `cron-5min.php` oraz uruchomienie przez harmonogram AZ.pl.

W razie wycofania przywróć komplet plików Etapu 08 oraz kopię bazy sprzed importu. Przeniesienie zapisów wykonanych po zmianie wymaga najpierw osobnej ich kopii i planu przeniesienia danych. Czysta instalacja korzysta z `install.sql`. Zachowaj istniejącą stronę domeny poza katalogiem portalu.
