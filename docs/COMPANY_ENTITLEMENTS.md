# Pakiety i przydział uprawnień

Punktem wyjścia jest pakiet podstawowy. Administrator z uprawnieniem `companies.grants` przydziela czasowy pakiet z uzasadnieniem po potwierdzeniu tożsamości. Serwer odczytuje bieżącą definicję i sprawdza termin podczas żądania. Nowe przyznanie zastępuje wcześniejszy przydział. Powrót do podstawowego cofa płatne przydziały.

| Pakiet | Proponowana cena miesięczna | Zdjęcia portfolio | Członkowie | Usługi | Oddziały |
| --- | ---: | ---: | ---: | ---: | ---: |
| Podstawowy | 0 zł | 5 | 0 | 6 | 1 |
| Premium | 49 zł | 30 | 0 | 16 | 2 |
| Business | 99 zł | 100 | 5 | 40 | 8 |
| Pro | 199 zł | 250 | 15 | 80 | 25 |

Operator może konfigurować ceny, limity, wariant wizytówki, statystyki i reklamę. Spadek limitu blokuje dodawanie nadmiarowych pozycji i dostęp nadmiarowych członków. Wcześniejsze pozycje pozostają zapisane. Cena jest parametrem przyszłej oferty. Etap 08 nie pobiera opłat i nie przetwarza odnowień.

Przyszła integracja promocji może korzystać z ładunku zawierającego identyfikator kampanii, potwierdzony przydział dla firmy, umiejscowienie, kategorię lub lokalizację, zakres ważności oraz etykietę „Sponsorowane”. Przewidziane umiejscowienia obejmują katalog, kategorię, lokalizację, stronę główną, rozszerzony profil, portfolio sponsorowane i banery. Wyświetlenie zależy od działającej kampanii, uprawnień oraz polityki kategorii. Reputacja, wyniki organiczne i status weryfikacji są liczone z ich własnych danych. Integracja rzeczywistych kampanii, płatności i abonamentów przypada na późniejsze etapy.

[Reklamy](ADVERTISING.md) · [Płatności](PAYMENTS.md)

## Opłacone okresy Etapu 11

Cennik dostarcza plan jako okno uprawnień z pozycją zakupu i utrwalonymi regułami. Płatny następny okres można zakupić ręcznie. Administrator może nadać terminowy dostęp w ramach oddzielnego rejestru. Koniec okresu przywraca odczyt właściwego planu i sprawdza aktualny limit dostępu zespołu. Zapisane wizytówki i zasoby firmy pozostają dostępne według zasad katalogu. [Abonamenty](SUBSCRIPTIONS.md) · [Kolejność uprawnień](ENTITLEMENTS.md)
