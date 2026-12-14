# Aktualizacja Etapu 13.3 do Etapu 14

Aktualizacja zachowuje istniejące dane Warszawy oraz historię zamówień, faktur, promocji, reklam i zgód. Odtwórz najpierw kopię plików i bazy na instalacji próbnej z osobnymi kluczami. Sprawdź sumę SHA-256 ZIP oraz zawartość `SHA256SUMS`.

1. Wyznacz okno serwisowe i zarejestruj stan oczekujących webhooków, zamówień, korekt i kampanii. Wstrzymaj zapisy użytkowników i CRON na czas przełączenia wydania zgodnie z procedurą hostingu.
2. Wykonaj pełną kopię bazy w phpMyAdmin i plików przez FTPS. Uwzględnij konfigurację prywatną, grafiki i dotychczasowy `storage/app/private/premium-appearance.json`.
3. Zaimportuj jednokrotnie `sql/upgrade-13-to-14.sql` do bazy Etapu 13.3 przez phpMyAdmin. Polecenia DDL w MySQL zatwierdzają się niezależnie od transakcji DML. Po przerwaniu importu porównaj schemat ze stanem kopii przed kolejną próbą.
4. Wgraj kod aplikacji i zasoby kompilacji z tego samego ZIP, zachowując prywatny magazyn i `.env`. Ustaw `PORTAL_PROFILE=warszawa` i zachowaj adres z `/ogloszenia`. Usuń stare pliki cache konfiguracji, tras i widoków opisane w instrukcji instalacji. Wartości domyślne wyglądu uwzględnią dotychczasowy plik do pierwszej publikacji w panelu.
5. Sprawdź stronę publiczną, logowanie 2FA, ustawienia, historię faktur i kampanii oraz ostatni CRON. Wznów ruch i zadania po sprawdzeniu danych. Zweryfikuj zdarzenia zgromadzone podczas okna serwisowego zgodnie z procedurą operatorów.

Gdy próba aktualizacji się nie powiedzie, odtwórz spójne wydanie Etapu 13.3 wraz z kopią bazy w odizolowanym środowisku i porównaj operacje przyjęte po kopii. Właściciel rozliczeń zatwierdza rekonsyliację przed wznowieniem produkcji. Dodatkowe czynności opisuje [procedura kopii](BACKUP_AND_RECOVERY.md).

Dla nowej Ostrołęki użyj czystego SQL instalacji. Import i migracja istniejącej witryny Xostroleka.pl wymagają osobnego planu danych.
