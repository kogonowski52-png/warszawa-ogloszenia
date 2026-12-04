# Audyt Etapu 11 · Warszawa Usługi

Podstawa to Etap 10 na commicie `c93988d` z PR #9. Etap 11 wykorzystuje istniejące rozliczenia i wdrożony styl Warsaw Marketplace Premium.

| Obszar | Zakres |
|---|---|
| Cennik i zakup | Cena brutto i netto, rozróżnienie publikacji, odnowienia, pakietu, promocji i usług firmy. Wersjonowane dane produktu, kupony i jeden koszyk. |
| Publikacje | Polityka kategorii, konta i planu, oddzielny koszt odnowienia, płatne uprawnienie, moderacja, rozliczenie ostatniej jednostki i historia. |
| Promocja | Osobne sloty, aktualna kwalifikacja, rotacja, oznaczenie, harmonogram, podbicie, statystyki. Emisja firmy obejmuje także wybraną publiczną usługę. |
| Plany firmy | Okna Premium, Business i Pro, ręczne odnowienie, porównanie i wykorzystanie limitów, historia i zachowanie danych po końcu okresu. |
| Zestawy, kredyty i polecenia | Atomowe dostarczenie składników. Terminowe kredyty w rejestrze zleceń i zachowana kontrola zgód. Próby i polecenia domyślnie wyłączone. |
| Administracja | Osobne role i potwierdzanie operacji. Moderacja promocji, ręczne przydziały, ustawienia planów, raporty i kontrola agregatów. |
| Wydajność | p95 pulpitu 10,96 ms dla 500 tys. zamówień na gotowych agregatach. Odbudowa 73,99 s w środowisku testowym. |
| AZ.pl | Instalacyjny i aktualizacyjny SQL, układ publiczny/prywatny, FTPS, phpMyAdmin, diagnostyka, zadania krótkiego CRON i domyślnie wyłączona sprzedaż. |

[Monetyzacja](MONETIZATION.md) · [Benchmark](MONETIZATION_BENCHMARK.md) · [Aktualizacja 10 → 11](UPGRADE_STAGE_10_TO_11.md)

## Kwestie przed uruchomieniem

- Właściciel zatwierdza cennik, reguły zwrotu niewykonanych świadczeń, warunki prób, poleceń, retencję i informacje o promocjach cenowych.
- Operator płatności, sposób fakturowania, VAT i obowiązki KSeF wymagają decyzji właściciela i księgowości. Automatyczne płatności są wyłączone. Integrację testową weryfikujemy z dostawcą deterministycznym i podpisanymi zdarzeniami.
- Należy potwierdzić na koncie AZ.pl konfigurację PHP, MySQL, CRON i SMTP oraz wykonać próbę przywrócenia kopii. Proxy nie pozwoliło zweryfikować aktualnych stron pomocy AZ.pl i operatorów.
- Kampanie i AdSense pozostają na etapie kontraktu istniejących miejsc. Aktywacja wymaga zgody właściciela.

### Rejestr spraw otwartych

| Obszar | Brakujące potwierdzenie |
|---|---|
| Operatorzy | Rzeczywiste przejścia Sandbox P24 i PayU, podpisy zwrotów, umowa operatora, dostępność cykliczności i dane sprzedawcy. |
| KSeF i fiskalizacja | KSeF TEST, XAdES, tryby offline i szczególne, stawki VAT, fakturowanie i obowiązki fiskalne. |
| Hosting | Próba na koncie AZ.pl, rzeczywiste parametry PHP, CRON i MySQL, SMTP, DNS oraz Google OAuth. |
| Dane Warszawy i wyszukiwanie | Aktualizacja TERYT, kontrola współrzędnych oraz dalszy pomiar i optymalizacja pełnotekstowego wyszukiwania ofert oraz zleceń. |
| Prawo i sprzedaż | Przegląd opinii, zasad udostępniania kontaktów, regulaminu sprzedaży, subskrypcji, odstąpień, obniżek cen i zwrotów świadczeń. |

## Próby przeglądarkowe

W odizolowanym portalu Apache w podkatalogu `/ogloszenia/` przeszło 11 scenariuszy Playwright. Sprawdzono rzeczywisty koszyk z operatorem testowym, moderację płatnej publikacji, prawidłowe wygasanie emisji, zachowanie danych po Premium, odnowienie Business, wyścig dwóch pracowników o ostatnią jednostkę, dziesięć powtórzonych webhooków, wyłączenie przypomnienia, ważność przydziału administratora, pełny zwrot z korektą, zgodność agregatów i blokadę niezatwierdzonej sprzedaży produkcyjnej.

Galeria zawiera 24 pełne zrzuty Chromium, od 320 do 1920 px, w tym widoki tabletu i telefonu. Obejmuje cennik, porównanie planów, koszyk i płatność, promowane ogłoszenia i firmy, statystyki, pakiety publikacji i kontaktów, zakup abonamentu, panel firmy, administrację i pulpit finansowy. Każdy zapis wymaga braku poziomego przepełnienia i braku naruszeń testowanych reguł WCAG w axe. Dane sprzedawcy, klientów i zakupów w galerii są syntetyczne. Workflow publikuje galerię oddzielnie od paczki instalacyjnej.

Lokalna regresja PHP na MySQL 8.4.13 zakończyła się wynikiem 91 testów i 1349 asercji. PHPStan, Pint, kompilacja Blade i lint plików PHP przeszły. Jeden wyścig pracowników firmy wykorzystał dokładnie jedną jednostkę. Powtórzenie odbudowy zachowało wartości źródłowe, a równoległe próby rezerwacji zwrotu są częścią osobnego benchmarku finansów.

W bazie startowej jest 105 szkiców produktów z obsługą realizacji, w tym 18 pakietów ogłoszeń, 3 zestawy, 12 okresów płatnych planów, 31 wariantów promocji ogłoszeń i 25 wariantów promocji firm. Instalacja nie zawiera zamówień ani promocji. Zakończyło się 116 prób A–D. Import instalacji i zachowanie danych po zmianie wersji sprawdzono na MySQL 8.0.46 i 8.4.13.
