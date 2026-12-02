# Parametry kategorii

Formularz składa definicje od korzenia do liścia. Lokalna definicja zastępuje pole o tym samym identyfikatorze. Współdzielone definicje i przypisania mają osobne klucze, a flaga **Dziedzicz w podkategoriach** steruje zasięgiem. Definicje Etapu 05 pozostają częścią mechanizmu.

Typy obejmują tekst, liczbę całkowitą i dziesiętną, kwotę, datę, wartość logiczną, wybór, wybór wielokrotny, zakres i liczbę z jednostką. Osobne flagi określają obecność w filtrach, na karcie i w szczegółach. Przykład samochodów wykorzystuje markę, model i generację z trzema słownikami. Serwer odrzuca model spoza marki także w żądaniach z pominięciem przeglądarki.

Każda zmiana administracyjna zapisuje wersję definicji. Klucze typu i słownika pozostają stabilne. Nowy typ wymaga nowego klucza. Archiwizacja ukrywa pole w kreatorze, a jego wartości pozostają w JSON oferty i rewizjach. Zmiany etykiet słowników modyfikują bieżącą prezentację. Opcje historyczne można archiwizować bez usunięcia rekordu. [Słowniki](DICTIONARIES.md) · [ERD](DATABASE.md#erd-etapu-06)
