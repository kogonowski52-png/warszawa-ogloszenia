# Zapisane wyszukiwania

Zweryfikowane konto może zapisać maksymalnie 30 filtrów. Każdy zapis ma własną nazwę i schemat wersji. Panel pozwala uruchomić, usunąć i edytować zapis. Powiadomienia są wyłączone domyślnie, z wyborem rytmu codziennego lub tygodniowego. Wyszukiwanie w pobliżu zapisz z wyborem miejscowości zamiast danych z urządzenia.

Prywatny CRON pobiera maksymalnie dwanaście należnych zapisów. Kursor identyfikatora publikacji zaczyna się w chwili zapisu. Sprawdza się późniejsze, nadal publiczne dopasowania, a email obejmuje do pięciu tytułów i odnośnik do widoku. Zapis kursora i dodanie kolejki korzystają z transakcji. Wyłączenie konta zatrzymuje przetwarzanie. Zmiana warunków usuwa dotychczasowe oczekiwanie i ustala bieżący punkt startu.

Krótka historia należy do bieżącej sesji, z możliwością wyłączenia, czyszczenia i pojedynczego usunięcia. Centrum wiadomości i powiadomień ma odrębny etap. [SMTP](SMTP_CONFIGURATION.md) · [CRON](LISTING_LIFECYCLE.md)
