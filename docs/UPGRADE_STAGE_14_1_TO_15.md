# Aktualizacja Etapu 14.1 do Etapu 15

Wykonaj spójną kopię bazy i plików prywatnych oraz publicznych. Sprawdź odtwarzanie na odizolowanej instalacji. Ustal okno konserwacji, zatrzymaj CRON i wyłącz integracje wysyłkowe. Zweryfikuj SHA-256 paczki oraz profil w tabeli portal_installation.

Zaimportuj upgrade-14-1-to-15.sql przez phpMyAdmin. Dodaje tabele, uprawnienia i indeksy bez przepisywania dotychczasowych ogłoszeń, zleceń i dokumentów. Wgraj katalog prywatny oraz właściwy katalog publiczny przez FTPS zgodnie z instrukcją instalacji. Zachowaj APP_KEY, prywatny .env, pliki użytkowników i dane profilu. Sprawdź działanie wersji PHP, chronione ścieżki, 17 migracji i oba warianty podglądu.

W razie przerwania importu przywróć razem kopię bazy i plików z Etapu 14.1. DDL MySQL wykonuje niejawne zatwierdzenia. Po próbie przywróć zaplanowany CRON danej instalacji. [Kopie](BACKUP_AND_RECOVERY.md) · [Instalacja](INSTALLATION_AZ_PL.md)
