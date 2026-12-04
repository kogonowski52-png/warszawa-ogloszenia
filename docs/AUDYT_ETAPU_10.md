# Audyt wykonania Etapu 10

Podstawą jest commit `cf454dfc519d68115a719c629a0ad743f863f996` z PR #8, dla którego GitHub wykazał sukces kontroli Apache/MySQL i prototypów. Etap 10 znajduje się w szkicu PR #9 na gałęzi `etap-10-platnosci-fakturowanie`. Sprzedaż obejmuje wyłącznie własne produkty portalu. [Pull Request](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/9)

## Zakres techniczny

| Obszar | Wykonanie |
|---|---|
| Katalog, ceny i podatki | Wersjonowane ceny zależne od kategorii, konta i pakietu, ceny terminowe, rabat i podatek w groszach. Katalog początkowy nie uaktywnia produktu samodzielnie. Dane sprzedawcy są zatwierdzane przez inną uprawnioną osobę. |
| Koszyk i zamówienie | Sesja przypisana do konta, ponowna walidacja ceny, celu zakupu i zgód. Wersje cen, pozycje, kwoty i szyfrowane dane stron zachowuje MySQL. |
| Płatności i przydziały | P24 i PayU mają oddzielne kontrakty. Testowy adapter uruchamia się wyłącznie w trybie `testing`. Callbacki i odczyt operatora poprzedzają przydział w tabeli publikacji, pakietu albo kredytów. |
| Zwroty, reklamacje i uzgadnianie | Suma rezerwacji i zwrotów jest ograniczona kwotą wpłaty. Admin rozpatruje wniosek, sprawy i wyniki importu operatora. Potwierdzony zwrot planuje korektę. |
| Dokumenty i KSeF | Informacyjne potwierdzenia, pro forma, faktura i korekta. Numeracja transakcyjna, PDF z osadzonym fontem, XML walidowany lokalnym FA(3), szyfrowana sesja KSeF, weryfikacja dokumentu i UPO. |
| Panel | Zakupy i dokumenty konta, rozliczenia firmy w zakresie uprawnień, operacje administratora z 2FA, odczyt i eksporty. KSeF i rozliczenia operatora są dostępne w osobnych widokach. |
| AZ.pl | Jeden prywatny katalog aplikacji, publiczne assety i wejście w `/ogloszenia/`, FTPS/phpMyAdmin, PHP 8.4, MySQL 8.0.16+, krótkie zadania CRON, poczta SMTP, żadnego dodatkowego procesu usługowego. |

[Schemat i relacje](DATABASE.md) · [Architektura](ARCHITECTURE.md) · [Aktualizacja](UPGRADE_STAGE_09_TO_10.md) · [Galeria i przebiegi](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/workflows/foundation.yml?query=branch%3Aetap-10-platnosci-fakturowanie)

## Dowody lokalne

- **PHPUnit modułu finansowego w MySQL 8.4** · 12 testów i 159 asercji. Obejmuje zapis ceny, kupon zerowy, odrębną sesję testową, odrzucenie fałszywego podpisu, dziesięć powiadomień i pojedynczą realizację, odmowę dostępu do obcego PDF, limity zwrotów, poprawne netto importu, korektę, opóźnioną wpłatę oraz przywrócenie realizacji.
- **Próby sytuacji awaryjnych** · utracona odpowiedź rejestracji nie wysyła ponownie dyspozycji i może być rozliczona po wiarygodnym powiadomieniu, spóźniony lub cofnięty status nie usuwa potwierdzonej wpłaty, porzucona dzierżawa CRON wraca do kolejki, a niedostępność SMTP pozostawia wniosek do ponowienia bez cofania zakupu. Walidowano odrębną blokadę wysyłki do produkcyjnego KSeF.
- **Playwright na HTTPS w Apache i MySQL** · osiem lokalnych scenariuszy, zrzuty desktopowe, tablet i telefon oraz pobrany PDF. Przebieg sprawdza ekran od 320 do 1920 px, Axe na sklepie, checkout i pulpicie administracyjnym, równoległą obsługę dziesięciu callbacków oraz dwie równoczesne rezerwacje zwrotu.
- **PDF** · kontrola ekstrakcji potwierdza prawidłowe znaki m.in. dla „Warszawa Usługi – Łódź i Żoliborz” i „Świętokrzyska”. Test sprawdza osadzenie fontu DejaVu Sans w wygenerowanym pliku. PDF pozostaje chronionym zasobem.
- **Kontrakty operatorów** · Przelewy24 podpis, weryfikacja i zwrot, PayU OAuth, odpowiedź przekierowania i stan zwrotu, KSeF challenge, certyfikat publiczny, RSA/AES, uzgodnienie skrótu, XML, numer z odpowiedzi i odczyt UPO. Próby zakończyły się lokalnie na kontrolowanych odpowiedziach HTTP.
- **Pełna kontrola PHP i aplikacji** · 86 testów PHPUnit, 1 245 asercji. Przebieg pakietu przeszedł PHP lint, Pint, Larastan, sprawdzanie npm oraz weryfikację importu i aktualizacji 09 → 10 na MySQL 8.0.46 i 8.4.13. W Apache sprawdzono istniejącą stronę główną, prefiks, pocztę, blokadę publicznego CRON i brak dostępu do plików prywatnych. Łącznie 51 scenariuszy Playwright aplikacji przeszło bez pominięć.
- **Pomiary 10 tys., 100 tys. i 500 tys. zamówień** · na największej skali p95 pulpitu po zmianie indeksów wyniósł 5,25 s, listy 105,81 ms, CSV 1,31 s i webhooka 25,99 ms. Współbieżna próba zwrotu na każdej skali dała jedną rezerwację i trzy odmowy. [Szczegóły pomiaru](PAYMENT_BENCHMARK.md)

## Środowiska zewnętrzne i granice odbioru

| Powierzchnia | Status |
|---|---|
| Przelewy24 rzeczywisty Sandbox | Żądanie do `sandbox.przelewy24.pl` zakończone `CONNECT 403`. Brak dedykowanych danych stanowiska. Żadna transakcja nie trafiła do operatora. |
| PayU rzeczywisty Sandbox | Żądanie do `secure.snd.payu.com` zakończone `CONNECT 403`. Brak prywatnych danych POS. Wymaga sprawdzenia rzeczywistych metod i zwrotów dla stanowiska. |
| KSeF rzeczywiste TEST | Brak dedykowanego tokena i błąd proxy dla `api-test.ksef.mf.gov.pl`. Profil FA(3) oraz kontrakty zostały sprawdzone lokalnie. B2B poza obsługiwanym profilem, XAdES, offline i tryby szczególne pozostają otwarte. |
| Hosting AZ.pl | Pomoc techniczna zwróciła `CONNECT 403`. Próba Apache w tej samej strukturze ścieżek weryfikuje zachowanie paczki. Faktyczny pakiet, limity i połączenia wychodzące czekają na osobny odbiór. |
| Produkcja | Domyślnie wyłączona. W tym etapie nie wykonano produkcyjnej płatności, wysyłki faktury, wdrożenia ani rozpoczęcia Etapu 11. |

Zakres krajowy obejmuje korekty kwotowe po zwrotach. Przypadki innych korekt, niejednoznacznych rozrachunków i rozdzielenia podatku z rzeczywistego raportu operatora wymagają przeglądu księgowości. Do uruchomienia konsumenckich promocji i rozliczeń potrzebna jest weryfikacja prawa i procesu na rzeczywistym profilu. Próby kontrolowane nie zastępują odbioru prawdziwych sandboxów. [Warunki aktywacji](PRODUCTION_PAYMENT_CHECKLIST.md)

## Materiały odbiorowe

Workflow **Fundament Laravel** przygotowuje `warszawa-uslugi-etap-10-test.zip`, sumę SHA-256, `install.sql`, `upgrade-09-to-10.sql`, wyniki testów i galerię. Osobne artefakty to `aktualizacja-etap-09-do-10` i `galeria-etap-10`. Po rozpakowaniu galerii otwórz `index.html`. Zrzuty przedstawiają produkty, zamówienie, operatora testowego, rozliczenia firmy, fakturę testową oraz administrację na syntetycznych danych. [Przebiegi GitHub Actions](https://github.com/kogonowski52-png/warszawa-ogloszenia/actions/workflows/foundation.yml?query=branch%3Aetap-10-platnosci-fakturowanie)
