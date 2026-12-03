# Dopasowywanie wykonawców

Publikacja i ponowne otwarcie zlecenia aktualizują `request_match_work`. CRON przetwarza maksymalnie cztery partie po 40 kandydatów, z przerwaniem na podstawie wspólnego limitu czasu. Kursor firmy i rewizja są zapisywane razem z dopasowaniem i zdarzeniem powiadomienia. Rynek nie uruchamia tego zadania przy wizycie HTTP.

Warunki wejściowe obejmują opublikowaną wizytówkę, aktywne konto z potwierdzonym e-mailem, kategorię pokrewną i dojazd albo pracę zdalną. Reguły klienta mogą dodatkowo wymagać aktualnej weryfikacji. Preferencje firmy filtrują kategorie, miejsca, termin, promień i minimalny publiczny budżet. Lokalizacja jest punktem referencyjnym z Etapu 06.

| Sygnał | Punkty |
|---|---:|
| Specjalizacja dokładna albo kategoria pokrewna | 47 albo 27 |
| Dopasowanie geograficzne lub praca zdalna | 27 |
| Opublikowana usługa z branży | 12 |
| Aktywna weryfikacja | 8 |
| Ocena z rzeczywistych opinii | do 6 |

Domyślny próg to 45 punktów. Pakiety nie uczestniczą w punktacji. Limit alertów i ręcznych zaproszeń wynika z konfiguracji. Klient zaprasza firmę wybraną z aktualnych dopasowań. Tylko zaproszone firmy widzą prywatne zlecenie. Dopasowania liczą się ponownie po publikacji rewizji. Ustawienia firmy obowiązują przy następnym przetwarzaniu.
