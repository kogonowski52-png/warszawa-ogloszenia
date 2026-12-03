# Giełda zleceń

Giełda działa pod `/ogloszenia/zlecenia/`. Klient publikuje zapotrzebowanie na usługę, a firmy odpowiadają własnymi ofertami. Wystawianie ogłoszeń, pytanie do konkretnej firmy i zlecenie usługowe mają osobne ścieżki. Praca zarobkowa zachowuje dotychczasowy typ ogłoszenia.

| Użytkownik | Ścieżka | Zakres |
|---|---|---|
| Odwiedzający | `/zlecenia/` | Najnowsze zlecenia, kategorie, miejscowości, filtry, zdjęcia publiczne, widok listy, siatki i mapy |
| Klient | `/konto/zlecenia` | Szkice, status publikacji, porównanie, zaproszenia, decyzje i historia realizacji |
| Firma | `/konto/biznes/{firma}/zlecenia` | Dopasowania, zaproszenia, oferty, statystyki, preferencje i przydziały |
| Moderator | `/admin/zlecenia` | Publikacja, rewizje, zgłoszenia, odwołania, statystyki i audyt w granicach uprawnień |

Ścieżki są podane względem katalogu aplikacji. Moduł `App\Modules\ServiceRequests` korzysta z hierarchii i współrzędnych referencyjnych Etapu 06, komunikatora Etapu 07 oraz uprawnień, wizytówek i opinii Etapu 08.

Gość może przygotować szkic. Właściciela utrwala pierwsza autoryzowana zmiana po zalogowaniu. Publikacja wymaga e-maila zweryfikowanego przez portal i decyzji moderatora. Szczegóły o dostępie, przypadkach granicznych i pomiarach są w [audycie Etapu 09](AUDYT_ETAPU_09.md).
