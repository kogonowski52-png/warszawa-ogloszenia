# Źródła lokalizacji

Wyciąg referencyjny jest w `portal/database/reference/locations.tsv`. Każdy wiersz wskazuje pole `registry` lub identyfikator GeoNames. Zbiór zawiera formalne rekordy regionalne, wszystkie dzielnice Warszawy i 129 miast lub wsi w otoczeniu. Nazwy miejscowości i hierarchię źródłową sprawdzono w migawce TERC i SIMC, a punkty przypisano z GeoNames po dopasowaniu nazwy i regionu. Przy niejednoznacznych wynikach sprawdzono właściwy powiat lub zostawiono pole puste.

| Dane | Wersja i zakres | Warunki |
|---|---|---|
| GUS TERYT, TERC i SIMC | Migawka z 27–28 marca 2018 r., stan widoczny w CSV z 2 stycznia 2018 r. Odczyt z przypiętego publicznego lustra. Użyto kluczy, nazw i hierarchii referencyjnej. | Dane urzędowe. Licencja Apache-2.0 repozytorium lustra dotyczy kodu. Warunki ponownego wykorzystania dla nowszego eksportu trzeba odczytać z GUS przy jego pobraniu. [Rejestr GUS](https://eteryt.stat.gov.pl/) · [Migawka TERYT](https://github.com/pgrela/teryt/tree/bf713731d0d09460e96d2c037a2853c45abc4070/src/main/resources) |
| GeoNames za pośrednictwem geonamescache | Rozprowadzana paczka 3.0.2, filtr kraju PL, województwa mazowieckiego i otoczenia Warszawy. Punkty referencyjne pochodzą z rekordów o podanych identyfikatorach. | Dane GeoNames udostępniane na CC BY 4.0. Atrybucję zachowano w tabeli i w tym dokumencie. [GeoNames](https://www.geonames.org/export/) · [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) · [geonamescache](https://github.com/yaph/geonamescache) |

Próba odczytu aktualnych portali GUS oraz Geoportal zwróciła blokadę `CONNECT 403` w sieci środowiska. Zbiór ma datowany, jawny stan źródła. Niepewne współrzędne Janków i Michałowic pozostają puste. Podmiana pełnego zbioru wymaga porównania identyfikatorów, źródeł, dat i inspekcji duplikatów. [Lokalizacje](LOCATIONS.md)
