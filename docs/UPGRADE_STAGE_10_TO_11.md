# Aktualizacja Etapu 10 do 11 na AZ.pl

Paczka CI zawiera katalog prywatny, publiczny podkatalog `ogloszenia/`, osobny instalacyjny SQL i plik `sql/upgrade-10-to-11.sql`. Import aktualizacji wymaga bazy MySQL 8.0+ z ukończonymi dziesięcioma wcześniejszymi migracjami. Przećwicz aktualizację na kopii bazy i plików. Zachowaj istniejący klucz aplikacji, konfigurację SMTP, pliki użytkowników i dokumenty.

1. Zweryfikuj sumę SHA-256 paczki i plik `SHA256SUMS`. Sprawdź PHP 8.4, wymagane rozszerzenia i możliwość uruchamiania harmonogramu w PHP CLI. Skorzystaj z [diagnostyki AZ.pl](HOSTING_DIAGNOSTICS.md).
2. Na czas aktualizacji wstrzymaj zapisy do portalu oraz harmonogram. Jeżeli przyjmujesz płatności, zamknij nowe zakupy przed przerwą i zapisz stan otwartych płatności oraz kolejki. Po przerwie uzgodnij płatności z operatorem.
3. Wyeksportuj pełną bazę w phpMyAdmin. Pobierz przez FTPS kopie plików aplikacji, prywatnego `.env`, `storage` i katalogów mediów. Przywracaj bazę i pliki razem.
4. W phpMyAdmin wybierz wyłącznie bazę portalu i zaimportuj `upgrade-10-to-11.sql`. MySQL zatwierdza poszczególne polecenia DDL. Przy błędzie przywróć kopię przed ponowną próbą.
5. Przez FTPS wgraj nową wersję prywatnych plików wraz z `vendor/` i publiczne pliki wyłącznie do `public_html/ogloszenia/`. Zachowaj konfigurację środowiska, przechowywane pliki użytkowników i uprawnienia do zapisu. Usuń pozostawione pliki cache konfiguracji i tras bieżącego wydania, jeśli były obecne.
6. Sprawdź cennik, panel firmy i uprawnienia administracyjne. Porównaj liczbę zamówień, historyczne dokumenty, salda kredytów i otwarte sprawy z kopią kontrolną. Zweryfikuj, że ścieżki prywatne i adres harmonogramu są zablokowane z WWW.
7. Wznów harmonogram PHP CLI i potwierdź przeliczenie pierwszych dni. Zweryfikuj raporty i zgodność kwot. Czysta instalacja korzysta z `install.sql`. Aktualizacja zachowuje aktywne produkty z Etapu 10, dodając nowe pozycje jako szkice.

Automatyczne odnowienia są wyłączone. Aktywacja płatności i potwierdzenie warunków sprzedaży podlegają procedurze [uruchomienia finansów](PRODUCTION_PAYMENT_CHECKLIST.md).
