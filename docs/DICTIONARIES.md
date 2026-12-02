# Słowniki referencyjne

Dane w `portal/database/reference/dictionaries.tsv` pochodzą z redakcji Warszawa Usługi. Nazwy marek, modeli i generacji są faktami identyfikującymi produkty, bez opisów, zdjęć i logotypów producentów. Zestaw startowy obejmuje popularne modele z oficjalnych ofert Toyoty, Volkswagena, Audi, BMW i pozostałych wymienionych marek oraz przykłady generacji. [Toyota](https://www.toyota.pl/) · [Volkswagen](https://www.volkswagen.pl/) · [Audi](https://www.audi.pl/) · [BMW](https://www.bmw.pl/)

Klucz słownika i klucze opcji są stabilne. Opcja modelu wskazuje markę, opcja generacji wskazuje model. Słowniki ogólne obejmują paliwa, przekładnie, nadwozia, nieruchomości, zatrudnienie, rozliczenia usług, elektronikę, materiały i jednostki.

Import administracyjny przyjmuje do 150 opcji JSON z polami `key`, `label`, opcjonalnym `parent` i `active`. Podgląd sprawdza duplikaty oraz powiązania. Zapis wymaga potwierdzenia, źródła i warunków wykorzystania. Istniejące nieprzesłane opcje zostają zachowane. Klucz nie może zmienić słownika nadrzędnego. [Administracja](CATEGORY_ADMINISTRATION.md)
