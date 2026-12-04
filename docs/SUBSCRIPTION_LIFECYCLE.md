# Cykl abonamentu

Stan zamówienia przed płatnością pochodzi z księgi rozliczeń. Po potwierdzeniu wpłaty powstaje jeden okres z identyfikatorem pozycji. Okres może być zaplanowany, aktywny, zakończony lub cofnięty. Nowy zakup pod blokadą firmy rozpoczyna się po ostatniej ważnej umowie albo od realizacji. Zmiana pakietu dotyczy kolejnego okresu.

Miesiące kalendarzowe liczymy w strefie Europe/Warsaw z ograniczeniem do ostatniego dnia miesiąca. Granice przechowujemy w UTC. Po terminie źródłowy odczyt uprawnień wybiera aktualnie ważny okres lub plan podstawowy. CRON dostarcza przypomnienie i obsługuje kolejkę zakupów.

Pełny zwrot cofa dany grant abonamentowy i związane niewykorzystane kredyty. Historia dokumentów i konfiguracji firmy pozostaje dostępna. Częściową korektę świadczenia uzgadnia obsługa. [Odnowienia](SUBSCRIPTION_RENEWALS.md)
