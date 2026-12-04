# Serie i numeracja dokumentów

Domyślne prefiksy to FV, KOR, PRO, ZAM i POT. Każda seria obejmuje rok i miesiąc Warszawy, np. `FV/2027/01/000001`. Dokument próbny otrzymuje odrębny prefiks `TEST-`. Prefiksy są krótkie, różne dla każdego typu i konfigurowalne w panelu operacyjnym.

Sekwencja jest blokowana przy utworzeniu dokumentu w tej samej transakcji. Unikalny numer i unikalny klucz wystawienia chronią przed ponownym użyciem. Nowa konfiguracja dotyczy przyszłych dokumentów. Wystawiony zapis zachowuje historyczny numer i przyjęty przypadek korekty.

[Odtwarzanie bez ponownego użycia numeru](FINANCIAL_DISASTER_RECOVERY.md)
