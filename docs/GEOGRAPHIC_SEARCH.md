# Wyszukiwanie geograficzne

Użytkownik wybiera miejscowość lub dobrowolnie uruchamia funkcję przeglądarki. Aplikacja przyjmuje pozycję użytkownika zaokrągloną w JS do dwóch miejsc. Przydział do sesyjnej historii i zapis powiadomienia używają wybranej nazwy miejscowości. Odmowa przeglądarki pozostawia pełne wyszukiwanie tekstowe i listę.

Punkty ofert pochodzą ze słownika miejscowości i dzielnic. Zapytanie najpierw sprawdza granice prostokąta współrzędnych, następnie używa `ST_Distance_Sphere(POINT(lon,lat), POINT(lon,lat))`. Odległość jest w linii prostej. Wyszukiwanie promienia pomija miejsca bez punktów. Sortowanie odległości umieszcza takie rekordy na końcu. Administrator może zmieniać zakresy do 100 km. [Źródła](LOCATION_DATA_SOURCES.md) · [Mapa](MAP_INTEGRATION.md)
