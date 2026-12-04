# Audyt techniczny Etapu 12 · system reklamowy

## Zakres i kryteria

| Obszar | Implementacja |
| --- | --- |
| Inwentarz | 25 miejsc w widokach publicznych, cztery wyłączone kontrakty CMS, osiem formatów i przełączniki administracyjne |
| Kampanie | Szkice, autosave z rewizją, podgląd, prywatne WebP i logo, odrębne akceptacje kampanii i wersji, operacyjne powiadomienia |
| Sprzedaż | Czas, pakiet, CPM, wyłączność i rotacja z istniejącym systemem zamówień |
| Pojemność | Transakcje MySQL, blokady powierzchni w stałej kolejności, ograniczony TTL, obsługa późnej płatności |
| Emisja | Kontekst i wykluczenia, urządzenie, czas warszawski, limity dzienne i łączne, waga, uzupełnienie kampanią własną |
| Dane | Osobny rejestr reklamy, dzienne raporty i wersjonowana odbudowa agregatów Etapu 11 |
| Dostęp | Uprawnienia kont i zespołów, oddzielone finanse, administracja z 2FA i świeżą autoryzacją |

## Wyniki, artefakty i kontrola wizualna

| Weryfikacja | Wynik lokalny |
| --- | --- |
| PHPUnit na PHP 8.4.28 i MySQL 8.4.13 | 101 testów i 1452 asercji w pełnym przebiegu. Dwie wcześniejsze próby zdjęć osobno przy limicie produkcyjnym 128 MiB przeszły z 47 asercjami. |
| Playwright w Apache pod /ogloszenia/ | 11 scenariuszy. Weryfikacja obejmuje zakup, moderację, spóźnioną płatność, zgodę na nowy termin, kontekst ogrodzeń i Mokotowa, widok mobilny, własność, wygaśnięcie, deduplikację i przełącznik z aktywnym cache. |
| Dostępność i galeria | 27 pełnych zrzutów z Chromium przy szerokościach 320, 390, 768, 1440 i 1920 px. Sprawdzono szerokość dokumentu i reguły axe dla WCAG 2 A/AA oraz 2.1 A/AA. |
| Migracja MySQL 8.4 | Lokalna próba aktualizacji od Etapu 04 do Etapu 12 zachowała wcześniejsze dane, historyczny zakup, fakturę, korektę, sesję i generację 1 raportów. |
| Próby równoległe | Sześć par posiadaczy dwóch kampanii otrzymało po jednej rezerwacji wyłącznej na parę. Trzy równoległe zgłoszenia ostatniego wyświetlenia pozostawiły jedną jednostkę. |
| Narzędzia | Vite zbudował zasoby, PHPStan i Pint sprawdzono w tej samej wersji PHP. Status poszczególnych przebiegów GitHub jest w szkicu PR. |

Ręczny przegląd obrazów objął hierarchię i typografię oferty, odstępy w kreatorze, widoczność etykiety reklamy, rozmiar miejsca w wynikach i na telefonie oraz osobne prezentacje administratora i reklamodawcy. Poprawiono wygląd pól i przełączników podglądu po pierwszym przeglądzie. Galeria zawiera wyłącznie dane osobnej bazy testowej. [Pull Request, dokładne wyniki i artefakty](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/11)

## Benchmark lokalny

Pierwszy pełny przebieg na 100 tys. kampanii historycznych, trzech kampaniach aktywnych i milionie zdarzeń zapisał następujące wyniki.

| Scenariusz | Mediana | p95 | Maks. zapytań |
| --- | ---: | ---: | ---: |
| Strona główna bez reklam | 18,733 ms | 24,925 ms | 14 |
| Strona główna z trzema reklamami przed dopracowaniem planu SQL | 145,425 ms | 221,967 ms | 17 |
| Dobór miejsc przy 1 tys. kampanii historycznych | 4,075 ms | 4,323 ms | 4 |
| Dobór miejsc przy 10 tys. kampanii historycznych | 12,916 ms | 15,082 ms | 4 |
| Dobór przy 100 tys. po aktualizacji statystyk i ustabilizowaniu planu SQL | 2,361 ms | 2,657 ms | 4 |
| Kwalifikacja wyświetlenia i blokada limitu | 12,769 ms | 15,993 ms | 22 |
| Rejestracja kliknięcia | 6,648 ms | 9,539 ms | 12 |
| Agregacja 250 zdarzeń | 15,113 ms | 18,207 ms | 5 |
| Raport reklamodawcy | 4,713 ms | 5,466 ms | 1 |

Agregacja miliona historycznych zdarzeń dała 444 500 kwalifikowanych jednostek zgodnych z rejestrem. Dokończenie projekcji partiami po 1000 trwało 48,72 s w benchmarku CLI. Plik zdarzeń i indeksy zajęły około 538 MiB według statystyk MySQL. Szczyt PHP w przebiegu wynosił 34 MiB. Lokalna przestrzeń ograniczyła próbę do miliona zdarzeń. Czas wyniku zależy od statystyk i planu MySQL, obciążenia i konfiguracji bazy. [Skrypt i warunki pomiaru](AD_BENCHMARK.md)

## Problemy wykryte w testach

Test równoległy ujawnił, że przy transakcji czekającej na blokadę powierzchni odczyt samej tabeli rezerwacji nie wystarczał do zauważenia nowego powiązania powierzchni. Odczyt obu tabel jest teraz blokujący, a blokada powierzchni poprzedza kontrolę dostępności. Sześć powtórzeń przeszło po zmianie. Większy wspólny proces PHPUnit przekroczył budżet pamięci symulowanych uploadów. Te scenariusze przeszły także uruchomione osobno w limicie 128 MiB.

## Ustalenia do odbioru

Wspólna pojemność miejsca obejmuje wszystkie jego konteksty i urządzenia. Zamówienia spóźnione wchodzą do finansowego wyjaśnienia. integracja pakietów reklamowych z abonamentem, zewnętrzny AdSense, CPC oraz dodatkowe zaawansowane reguły nieważnego ruchu pozostają do dalszej decyzji. CMS ma zarezerwowane klucze. Zakup komercyjny jest wyłączony.

Próba pobrania oficjalnych materiałów AZ.pl w środowisku roboczym dała odpowiedź proxy 403. Wymagania potwierdzone w Apache i MySQL służą do przygotowania instalacji przez FTPS i phpMyAdmin. Dostępność rozszerzeń, limity bazy, zasady katalogu i model CRON wymagają próby na faktycznym pakiecie AZ.pl. [Hosting](HOSTING_AZ_PL.md)

Otwarte są Sandbox Przelewy24, Sandbox PayU, KSeF TEST, KSeF XAdES, tryby offline i szczególne, faktyczny pakiet AZ.pl, SMTP i DNS, Google OAuth, aktualizacja TERYT, weryfikacja współrzędnych, optymalizacja wyszukiwania pełnotekstowego, przegląd prawny opinii, zasady kontaktów, regulamin sprzedaży, warunki abonamentów, zwroty, podatki i fiskalizacja, umowa operatora płatności, regulamin i moderacja reklam, przejrzystość, prywatność i zgody oraz AdSense. [Lista operacyjna](PRODUCTION_PAYMENT_CHECKLIST.md) [Rejestr techniczny](TECHNICAL_DEBT.md)
