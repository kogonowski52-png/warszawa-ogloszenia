# Rejestr długu technicznego

| Priorytet | Stan | Plan rozwiązania i warunek odbioru |
| --- | --- | --- |
| P0 | Zgodność faktycznego pakietu AZ.pl pozostaje do potwierdzenia. | Przed planowaniem publikacji przeprowadzić diagnostykę przy PHP 8.4, MySQL 8.0+, Apache, prywatnym katalogu, limitach transferu i wykonania, CRON i SMTP. Udokumentować próbę instalacji i aktualizacji przez FTPS i phpMyAdmin. |
| P1 | Popularna fraza przy 500 tys. ofert w Etapie 06 miała medianę około 4,77 s, sortowanie cenowe około 3,07 s. | Przed publikacją odtworzyć profil zapytań na reprezentatywnym zbiorze, uzgodnić budżet czasu i ocenić indeksy lub agregacje. Zamknąć temat pomiarem po poprawkach lub zaakceptować jawnie z udokumentowanym limitem i monitoringiem. |
| P1 | Aktualne źródło części nazw lokalizacji to TERYT 2018. | Przed publikacją sprawdzić bieżące źródło TERYT, zaktualizować stabilne klucze z próbą porównawczą na kopii lub zaakceptować jawnie zakres użytych danych i datę aktualizacji. |
| P1 | Część lokalizacji nie ma zweryfikowanych współrzędnych. | Przed publikacją udokumentować kompletność i pochodzenie. Uzupełnić wiarygodne punkty i sprawdzić wyszukiwanie promieniowe lub uzgodnić świadomie dostępny zakres wyszukiwania geograficznego. |
| P2 | Parser wyników SMTP rozróżnia odmowę połączenia i stan niepewny. Współdzielony harmonogram wpływa na opóźnienie e-maili. | Przed publikacją zweryfikować próbę z rzeczywistym SMTP i obserwacją stanów. Podczas eksploatacji oceniać niepewne pozycje z logami dostawcy. Zmianę kanału lub transportu rozpatrzyć wraz z wynikami prób. |
| P2 | Eksport dużej liczby wiadomości korzysta z porcjowanej odpowiedzi HTTP i podlega limitowi wykonania na hostingu. | Przed publikacją zweryfikować proces dostępu do większych zbiorów i procedurę usuwania danych osobowych z treści i kopii. |

[Pomiary wyszukiwarki](SEARCH_BENCHMARK.md) · [Dane lokalizacyjne](LOCATION_DATA_SOURCES.md) · [Diagnostyka hostingu](HOSTING_DIAGNOSTICS.md)
