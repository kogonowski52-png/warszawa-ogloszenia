# Wyświetlenia, jednostki i budżet

Pakiet ma całkowity limit kwalifikowanych jednostek. Dzienny limit jest liczony według dnia w Warszawie. CPM zapisuje cenę tysiąca w groszach, a zużycie w tysięcznych częściach grosza. Stawka 2500 groszy za tysiąc oznacza dodanie 2500 tysięcznych grosza za kwalifikowane wyświetlenie. Baza odrzuca zdarzenie, jeśli koszt przekroczyłby opłacony limit.

Blokada wiersza kampanii obejmuje weryfikację, zapis zdarzenia i zwiększenie liczników. Idempotentna korekta obniża wykorzystanie pakietu albo CPM. Czas emisji tworzy opłaconą dostępność miejsca. Wyczerpanie przedpłaty nie wyzwala kolejnego obciążenia. [Rozliczenia](AD_BILLING.md)
