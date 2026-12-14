# Plan główny Marketplace Premium Engine

Warszawa Usługi łączy lokalne ogłoszenia, katalog przedsiębiorców i giełdę zleceń. Kupujący ma znaleźć ofertę blisko siebie, zrozumieć cenę i skontaktować się w portalu. Osoba prywatna może wystawić rzecz lub usługę. Firma zarządza profilem, ofertami, zleceniami i płatnymi opcjami dotarcia. Reklamodawca rezerwuje konkretną powierzchnię, a administracja rozlicza emisję, obsługuje zgłoszenia i nadzoruje jakość.

| Decyzja | Ustalenie |
|---|---|
| Rynek | Ostrołęka i okolice oraz osobno 18 dzielnic Warszawy i miejscowości podwarszawskie, polski, PLN, prezentacja dat w Europe/Warsaw |
| Produkcja | Najpierw `https://xostroleka.pl/`, później Warszawa Usługi pod `https://warszawa-uslugi.pl/ogloszenia/`. Obie instalacje mają osobne bazy, media, klucze oraz konfiguracje integracji. |
| Wydanie | ZIP z zależnościami i skompilowanymi assetami, SQL i instrukcja, instalacja oraz aktualizacja FTP/FTPS i phpMyAdmin |
| Zespół operacyjny | Wsparcie, moderacja, redakcja, finanse, sprzedaż reklam i administrator techniczny z oddzielnymi uprawnieniami |
| Realizacja | Etapami według [harmonogramu](ROADMAP.md), z odbiorem i dowodami testów po każdym etapie |

## Wartość i mierniki

| Obszar | Wynik do zmierzenia po uruchomieniu |
|---|---|
| Trafność wyszukiwania | Udział wyszukiwań z wynikiem i przejściem do szczegółów, rozbicie na lokalizację i kategorię po osiągnięciu progu prywatności |
| Podaż | Liczba aktywnych ofert, firm i zleceń, udział ofert kompletnych oraz odnowionych i czas od zgłoszenia do publikacji |
| Kontakt | Podjęte rozmowy i zweryfikowane odsłony kontaktu, bez uznawania wizyty za sprzedaż |
| Jakość i zaufanie | Zgłoszenia według typu, czas reakcji i ponowne otwarcia, odwołania uwzględnione, zgłoszone naruszenia reklamowe |
| Przychód | Opłacone i zaksięgowane pozycje, zwroty, zużycie pakietów, przychód po rozliczeniu, rezerwacje i zakończone kampanie |
| Doświadczenie | LCP, INP, CLS na poziomie widoku, opóźnienie wyszukiwania, błędy żądań, opóźnienie kolejek i koszt na operację |

Właściciel produktu uzgodni liczbowy cel biznesowy po zebraniu rzeczywistych danych. Raporty mają pokazywać okres, źródło, strefę czasu i definicję metryki.

## Etap 01

Zmieniamy wymagania w model domenowy, mapę modułów, kontrakty techniczne i plan wdrożenia. Trzy koncepcje prezentują ten sam produkt i zbiór przykładowych ofert w widoku głównym, wyników i szczegółów. Działania demonstracyjne służą ocenie hierarchii i ergonomii. Odbiór wymaga wykonanych testów, zrzutów i decyzji właściciela o wybranym kierunku. [Wyniki Etapu 01](PROJECT_STATUS.md)

## Ustalenia do odbioru projektu

- Właściciel wybiera A, B lub C oraz zatwierdza w Etapie 02 wzorce kart, nawigację, gęstość oraz inwentarz reklamowy. Kombinację elementów trzeba zweryfikować jako spójny system.
- Przed wdrożeniem aplikacji trzeba potwierdzić parametry pakietu AZ.pl i prywatne uruchamianie CRON. Budżety obciążenia i etapowanie waliduje się na odpowiedniku produkcji. [Wymagania hostingu](HOSTING_AZ_PL.md)
- Właściciel uzgadnia regulamin, polityki ogłoszeń, taryfy, rolę prawną w płatnościach i zwrotach, zasady opinii, retencję i dostawców usług. Dokumenty prawne wymagają weryfikacji przed publikacją. [Bezpieczeństwo](SECURITY.md)
- Sprzedaż dotyczy usług portalu takich jak publikacje, promocje, abonamenty i kampanie. Płatności pomiędzy stronami ogłoszenia wymagałyby osobnej decyzji produktowej, prawnej i technicznej.

[Wymagania](REQUIREMENTS.md) · [Architektura](ARCHITECTURE.md) · [Dane](DATABASE.md) · [System wizualny](DESIGN_SYSTEM.md) · [Odbiór](ACCEPTANCE_CRITERIA.md)
