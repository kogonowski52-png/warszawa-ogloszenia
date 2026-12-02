# Aktualizacja Etapu 05 do Etapu 06

1. Na odizolowanej kopii zweryfikuj pięć migracji Etapu 05, PHP 8.4 i MySQL 8.0+. Zachowaj spójny eksport bazy, prywatny plik `.env`, APP_KEY, pliki wydania i storage. Sprawdź możliwość odtworzenia.
2. W kontrolowanym oknie zatrzymaj zapisy i zadania CRON portalu. Prześlij pliki przygotowanego wydania przez FTPS. Zachowaj istniejący docroot, prywatny storage i stronę główną domeny.
3. W phpMyAdmin wykonaj `sql/upgrade-05-to-06.sql`. Potwierdź sześć migracji oraz identyfikatory kont, ofert i słowników. Plik rozszerza bieżący schemat, a nowe dane katalogowe dodaje po stabilnych kluczach.
4. Przełącz kod, uruchom prywatny CRON, potwierdź działanie listy, starej oferty, wyszukiwania i sesji. Dokumenty indeksu wyszukiwania starszych ofert uzupełniają się małymi partiami.
5. Przy przerwanym imporcie zatrzymaj ruch. MySQL oddzielnie zatwierdza DDL. Przywróć pasujące pliki Etapu 05 i zweryfikowany eksport bazy. Uzgodnij zmianę danych od chwili kopii przed wznowieniem zapisów.

Czysta instalacja na pustej bazie używa `sql/install.sql`. Pakiet zawiera osobny SQL historycznego przejścia 04 → 05 na potrzeby etapowanej próby. [Instalacja](INSTALLATION_AZ_PL.md) · [AZ.pl](HOSTING_AZ_PL.md)
