# Import i eksport ogłoszeń

Panel konta udostępnia funkcje dla uprawnienia `listings.transfer`. Eksport zawiera własne oferty, ceny, parametry, status i daty. CSV ogranicza pole typu formuła przez prefiks apostrofu. JSON zawiera dane ustrukturyzowane. Raport administracyjny ma odrębne uprawnienie.

Import przyjmuje UTF-8 z przecinkiem, do 256 KB i 100 wierszy. Pola obowiązkowe to `kind,category,title,description,price_mode,location`. `category` i `location` mają slugi słowników. Kwoty `price` i `price_to` mają format dziesiętny w PLN. `parameters` przyjmuje JSON zgodny z aktualną definicją. Wymaga poprawnego cytowania CSV.

Podgląd waliduje zakresy, atrybuty, kategorie i duplikaty. Zatwierdzanie tworzy najwyżej 20 szkiców w partii i sprawdza właściciela, klucz powtórzenia oraz limit szkiców. Dalsza edycja i publikacja przebiegają przez kreator, obowiązujące limity i moderację. Kod importu czyta przesłany plik i korzysta z lokalnych słowników. [Kreator](LISTINGS.md)
