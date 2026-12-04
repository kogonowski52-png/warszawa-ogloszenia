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
