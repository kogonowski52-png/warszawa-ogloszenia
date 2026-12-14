# Macierz odbioru Etapu 14.1

| Scenariusze | Warunek odbioru | Dowód |
|---|---|---|
| 1–7 | Pełny kreator, zdjęcie WebP, e-mail, kontrola stanu, decyzja i edycja z nową rewizją | Playwright i Mailpit, `scenarios.json`, zrzuty kreatora i moderacji |
| 8–10 | Zweryfikowany rozmówca, odpowiedź, sesja z zakresem oraz odzyskanie | Dwie osobne sesje przeglądarki i poczta testowa |
| 11–14 | Odnowienie, zakup promocji, jedno świadczenie i prywatny dokument | Checkout, operator testowy, ponowione powiadomienie i porównanie wyniku w MySQL |
| 15–19 | Branżowy szkic, decyzja, oferta firmy, porównanie, wybór i potwierdzenie wykonania | Obieg gościa, firmy i moderatora na Laravel |
| 20–23 | Konto, podwójny dowód przypisania, utrata dawnych uprawnień, dostęp zasobowy | Potwierdzenia z Mailpit oraz odpowiedzi obu sesji |
| 24 | Jedna publikacja przy limicie jeden i równoległych operacjach | Dwie karty przeglądarki i niezależna próba procesów PHP |
| 25–27 | Niezależne profile, ustawienia administratora i dostęp do dotychczasowej oferty | Trasy z obu profili, cookies, próba wyłączenia i operacja właściciela |
| 28 | Czyste bazy i brak danych prezentacyjnych | Instalacje MySQL i strona główna Ostrołęki w oddzielnej bazie |
| Instalacja | Aktualizacja z 14 FIX z zachowaniem identyfikatorów, konta testowe oddzielone | MySQL 8.0 i 8.4, Apache, ZIP, SQL i SHA-256 |
| Wydajność | 500 tys. rekordów obu typów, 100 tys. właścicieli, wygasłe szkice i tokeny | Raport generatora z rozkładami i próbami współbieżności |
| Dostępność | 320, 390, 768, 1440 i 1920 px, brak przepełnienia, zasoby, axe | Zrzuty obu profili oraz test odzyskania dostępu |

Wynik oznacza zaliczony przebieg przypisany do commitu. Każdy wcześniejszy obieg pozostaje częścią workflow odbiorowego.

[Audyt przebiegu](AUDYT_ETAPU_14_1.md)
