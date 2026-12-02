# Kryteria odbioru

## Etap 01

| Kryterium | Jak ustalić wynik |
|---|---|
| Zakres i model | AGENTS, README i komplet dokumentów projektu po polsku, model tabel i stanów, decyzje AZ.pl i 23 etapy z testami. Wszystkie wymagane moduły wymienione w [macierzy](REQUIREMENTS.md). |
| Koncepcje | Trzy samodzielne katalogi, własne logotypy SVG, inna hierarchia i układ, przełącznik, strona główna, wyniki i szczegóły w każdym wariancie. Na głównej kategorie, wyszukiwanie lokalne, promowane i najnowsze, reklama, firmy, usługi, zlecenia, dzielnice, poradniki, stopka i mobilna nawigacja. |
| Prototyp przeglądarkowy | Działają fraza, lokalizacja, cena i kategoria, zmiana sortu i siatki/listy, otwarcie szczegółów, galeria, obserwowanie i menu mobilne. Stan pusty i odmowa walidacji mają zrozumiały tekst. Dane jawnie demonstracyjne, zasoby lokalne z opisem pochodzenia. |
| Macierz prezentacji | 36 zrzutów viewportowych na 9 widokach i czterech rozmiarach. Kontrola obrazu, kontrastu, odstępów, fokusu, błędów ładowania i przepełnienia. Miejsce zrzutów i sposób odtworzenia w README. |
| Zmiana do przeglądu | Uruchomiony Playwright, wyniki z rzeczywistego przebiegu, workflow GitHub Actions bez wdrażania, raport problemów i rzeczy do zatwierdzenia, przygotowana gałąź do PR. |
| Decyzja | Właściciel wybiera kierunek spośród A, B i C i ustala, które elementy zostaną dopracowane w Etapie 02. |

Ocena graficzna i potwierdzenie parametrów AZ.pl są odrębnymi warunkami. Wynik w przeglądarce lokalnej potwierdza Etap 01 w zakresie build/test prototypów. Próba rzeczywistego PHP i CRON na AZ.pl jest bramką uruchomienia fundamentu i wydania. [Raport](PROJECT_STATUS.md)

## Odbiór modułów produkcyjnych

| Grupa | Oczekiwany, sprawdzalny rezultat |
|---|---|
| Publiczne, wyszukiwanie i ogłoszenia | Z zatwierdzonej oferty powstaje widok w listach, na mapie i szczegółach pod właściwym URL. Filtrowanie par typów działa na polskich danych. Po wygaśnięciu i moderacji oferta przestaje być publiczna, indeks i media synchronizują się. Import działa po wznowieniu, zdjęcia są przekodowane, porównanie działa w zgodnym schemacie. |
| Konto i wiadomości | Weryfikacja, logowanie i odzyskanie konta w przeglądarce, 2FA dla panelu, odmowa wysyłki i dostępu osobie obcej lub zablokowanej. Polling mieści się w limicie AZ.pl, po reopen wątek pobiera tylko zmiany. |
| Firmy, reputacja i zlecenia | Weryfikacja firmy i skuteczna edycja przez właściwą rolę, publikacja tylko publicznych pól. Uprawniona opinia i odpowiedź widoczne zgodnie z moderacją. Każde zlecenie ma spójny wynik wyboru i zamknięcia. |
| Rozliczenia | Spójny snapshot cen i jednostek, rozliczenie wpłat i zwrotów z rzeczywistych źródeł. Testy równoległego callbacku, nadpłaty, ponowienia faktury i limitów. Sandbox obu PSP, kontrola podpisów i przejść. |
| Reklama i monetyzacja | Konflikt terminów odrzucony transakcyjnie, inwentarz, rozmiary i cap egzekwowane. Sloty nie przesuwają treści po ładowaniu. Sponsor i reklama jawne. AdSense na kwalifikujących się widokach zależnie od zgody; test odmowy. |
| Panel, CMS i analityka | Przypadki użycia z macierzy panelu odzwierciedlają role, raporty i eksporty mają rzeczywiste źródła, historia decyzji jest audytowana. Projekcje i agregaty weryfikowalne z bazy. Zarządzanie cenami, promocjami, ustawieniami i redakcją bez zmian kodu. |
| AI | Sygnały wymiennych dostawców i kontrola budżetu, limitu, zgód, brak utraty klasycznych funkcji po awarii. Moderacja publikuje decyzję człowieka z historią. |
| SEO, mobilność, dostępność | Prawidłowe metadane i statusy w prefiksie, kanał sitemap i kontrola root robots. Widoki WCAG 2.2 AA po audycie, responsywność i zakres PWA, osiągnięte budżety wydajności albo jawnie uzgodniony wyjątek. |
| Wydanie AZ.pl | ZIP z zależnościami, SQL i hashe, test diagnostyki PHP, MySQL i FTP/FTPS, `.htaccess`, SMTP, bezpieczny instalator i pierwszy administrator, podwójna blokada CRON. Potwierdzone prywatne wykonanie i publiczne 403/404. Zmiany tylko w granicach portalu. |
| Prywatność i prawo | Sprawdzony eksport, anonimizacja, cofnięcie zgód, odtworzenie po awarii, zgłoszenia i odwołania. Obowiązki z kwalifikacji prawnej i zatwierdzone teksty z wersjami. Kopie i audyt mają próbę awaryjną. |

Przy odbiorze nie pomijać nieudanych kontroli. Każda blokada otrzymuje właściciela i warunek ponownej próby. [Szczegóły testów](TESTING.md) · [Plan etapów](ROADMAP.md)
