# Zabezpieczenia modułu finansowego

- Oddzielne zestawy danych do Przelewy24, PayU i KSeF są w prywatnym `.env`. Identyfikatory stanowisk i statusy konfiguracji można sprawdzić w izolowanej administracji. Przy rotacji zapisz mapę aktywnych transakcji, wstrzymaj tworzenie nowych operacji, rozlicz stare zdarzenia i zwroty na właściwym stanowisku, następnie wprowadź nową konfigurację i sprawdź podpis na środowisku testowym.
- API używają stałych hostów HTTPS dla wybranego trybu, krótkiego limitu połączenia, walidacji TLS i odpowiedzi. Redirect PayU jest ograniczony do hosta operatora. Zwrot w nieznanym stanie nie jest wysyłany powtórnie automatycznie.
- Rozliczenia wymagają uprawnień finansowych. Administrator musi mieć 2FA, a operacje zapisu i eksportu podatkowego wymagają świeżego potwierdzenia. Rozliczenia firmy mają oddzielne możliwości zakupu i odczytu. Uprawnienie dotyczy jednej firmy i bieżącej własności. Link do dokumentu jest sprawdzany przy każdym pobraniu.
- Dane nabywcy, sprzedawcy, dokumenty, uzasadnienia i tajne tokeny zadania KSeF są szyfrowane kluczem aplikacji. Zapis wyjątków SQL jest ograniczony do kodu błędu. Treść powiadomień operatora jest normalizowana, a podpisy nie trafiają do rejestru.
- Dla endpointów poza webhookami obowiązują mechanizmy sesji i CSRF. Ceny i dostępne ilości są liczone po stronie serwera. Dostęp testowego operatora wymaga zarówno kodu trybu, jak i środowiska `testing`.

[Aktywacja i wymagane próby](PRODUCTION_PAYMENT_CHECKLIST.md) · [Odtwarzanie](FINANCIAL_DISASTER_RECOVERY.md)
