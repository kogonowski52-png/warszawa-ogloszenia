# Dziennik audytu

Centralny dziennik przechowuje operacje wyglądu, biblioteki, opracowania spraw, kopii, konserwacji, ponowień kontroli kolejki i eksportu. Rekord zawiera czas UTC, operatora, operację, typ i identyfikator obiektu, zmienione pola, wynik i ULID korelacji. Panel nie zawiera edytora ani mechanizmu usuwania zdarzeń. Zachowano dzienniki kont, ogłoszeń, firm, zleceń, finansów i reklam, ponieważ zawierają historię właściwą dla tych modułów.

Ekran dziennika filtruje operację, typ, operatora, korelację i datę. Eksport wymaga odrębnego uprawnienia i ponownego potwierdzenia tożsamości. CSV jest strumieniowany ze stałą górną granicą rekordu i limitem 10 000 wierszy. Pola wydania pomijają hasła, klucze, tokeny, prywatne załączniki i treści rozmów.
