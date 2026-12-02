# Aktualizacja Etapu 03 do Etapu 04 przez FTPS i phpMyAdmin

1. Na odizolowanej kopii sprawdź środowisko zgodne z PHP 8.4 i MySQL 8.0.16+. Zrób spójne kopie SQL, plików i prywatnej konfiguracji. Sprawdź, czy w `migrations` są trzy migracje Etapu 03.
2. W kontrolowanym oknie zatrzymaj ruch zapisujący i CRON portalu. Użyj mechanizmu konserwacji portalu lub testowej domeny. Przygotuj komplet nowych plików prywatnych i publicznych w wersjonowanym obszarze FTPS.
3. W phpMyAdmin wybierz bazę portalu i zaimportuj `sql/upgrade-03-to-04.sql`. Plik dodaje kolumny, indeksy i tabele oraz uzupełnia role i identyfikatory kont. Zachowuje ID poprzednich kont, hashe, istniejące przypisania ról, oferty i dane systemowe. Sprawdź cztery migracje i porównaj odczyty z kopią.
4. Przełącz wydanie na nowe pliki i zachowaj istniejący `APP_KEY`. Uzupełnij prywatną konfigurację SMTP, dokumentów prawnych i ewentualnego Google. Upewnij się, że PHP obsługuje GD z WebP i ma zapis w prywatnym storage. Poprzednie sesje plikowe nie są importowane. Użytkownicy logują się ponownie.
5. Sprawdź zachowanie istniejącej strony głównej, podkatalogu i ofert. Sprawdź sesję, pocztę oraz uruchomienie CRON. W przypadku pierwszej instalacji administracji wykonaj jej osobną procedurę.

MySQL wykonuje DDL z własnymi punktami zatwierdzenia. W przypadku przerwanego importu wstrzymaj ruch, zachowaj zapis błędu i odtwórz kopię, zanim ponowisz próbę. Zmianę schematu wycofuje się przez zweryfikowaną kopię bazy i odpowiadające jej pliki, w tym prywatną konfigurację. CI uruchamia import do odrębnej bazy Etapu 03 z istniejącym kontem, rolą i ofertą. [Instrukcja AZ.pl](INSTALLATION_AZ_PL.md) · [Procedura administratora](ACCOUNT_SECURITY.md)
