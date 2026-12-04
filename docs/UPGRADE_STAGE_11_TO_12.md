# Aktualizacja Etapu 11 do Etapu 12 na AZ.pl

1. Zapisz kopię całej bazy w phpMyAdmin oraz kopię aplikacji przez FTPS. Uwzględnij katalog prywatny, konfigurację, pliki użytkowników i istniejący publiczny katalog /ogloszenia/. Sprawdź możliwość odtworzenia kopii na osobnej bazie.
2. Pobierz ZIP i SHA-256 z jednego przebiegu GitHub Actions, zweryfikuj pliki w paczce. Ustal docelowe PHP 8.4 i MySQL. DDL w MySQL może zatwierdzać się osobno, dlatego ustal okno serwisowe i rozmiar tabel finance_orders i mon_finance_days.
3. Zatrzymaj zapisy i zadania CRON w oknie zmiany. Sprawdź wpis 2026_12_02_000011_create_monetization w migrations. Zaimportuj upgrade-11-to-12.sql dokładnie raz w tej samej bazie. Plik dopisuje referencje inwentarza, uprawnienia, indeksy i kolumny generacji. Wcześniejsze wiersze raportów stają się generacją 1.
4. Prześlij przez FTPS pliki prywatne poza docroot i pliki publiczne w /ogloszenia/. Zachowaj istniejący .env i storage, uwzględnij osobne flagi PORTAL_ADVERTISING=false i PORTAL_AD_SALES=false. Dopasuj prawa zapisu dla storage i istniejącego pliku CRON zgodnie z dokumentacją instalacji.
5. Sprawdź stronę główną domeny, /ogloszenia/, logowanie, ofertę reklamową, panel i dane historyczne zamówień. Wznów CRON, potwierdź jego prywatny charakter i sprawdź stan agregatu. Zabezpiecz lub usuń diagnostykę po wykonaniu testów.

W razie przerwanego importu przywróć razem kopię bazy i odpowiadające wydanie plików. Zachowaj zdarzenia i logi z okresu awarii do porównania. Późniejsze zamówienia i nowe materiały wymagają uzgodnienia z operatorem przed odtworzeniem starszej kopii. [Instalacja AZ.pl](INSTALLATION_AZ_PL.md) [Wymagania hostingu](HOSTING_AZ_PL.md)
