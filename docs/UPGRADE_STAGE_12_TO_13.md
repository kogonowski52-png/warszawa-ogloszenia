# Aktualizacja Etapu 12 do 13

1. Sprawdź sumę SHA-256 paczki i wykonaj kopię kodu, prywatnej konfiguracji, plików użytkowników oraz bazy. Przećwicz aktualizację na odizolowanej kopii MySQL 8.0 lub 8.4.
2. Zatrzymaj zapisy i zadania CRON na czas zmiany. Sprawdź ostatnią migrację 2026_12_02_000012_create_advertising. Zaimportuj upgrade-12-to-13.sql dokładnie raz w tej samej bazie przez phpMyAdmin. DDL MySQL zatwierdza się osobno. Po przerwaniu importu przywróć kopię, skoryguj przyczynę i powtórz próbę.
3. Wgraj wersję pod /ogloszenia/ z zachowaniem rozdziału docroot i katalogu prywatnego. Zachowaj APP_KEY, ustawienia bazy, prywatny storage i pliki użytkowników. Sprawdź uprawnienia, ciasteczka prefiksu, stronę główną portalu, rezerwacje, raport i centrum prywatności.
4. Sprawdź stan wyłączony AdSense, płatności i KSeF. Zatwierdzenie integracji produkcyjnych odbywa się w odrębnym oknie i pod osobną kontrolą. Wznów prywatny harmonogram PHP CLI po weryfikacji.
5. Przy wycofaniu przywróć razem kopię bazy i odpowiadający jej kod Etapu 12. Archiwum Etapu 13 stanowi część danych do odbudowy projekcji reklamowej.

[Instalacja i prawa plików](INSTALLATION_AZ_PL.md) · [AdSense](ADSENSE.md) · [CMP](CMP.md)
