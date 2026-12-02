# Adresy i indeksowanie

| Rodzaj | Adres pod `/ogloszenia/` | Reguła |
|---|---|---|
| Kategoria | `/kategoria/{slug}` | Canonical własnego adresu. Indeksowanie po włączeniu flagi portalu, publikacji oferty i dopuszczeniu w panelu. |
| Lokalizacja | `/lokalizacja/{slug}` | Podobna reguła jak dla kategorii. |
| Kategoria z lokalizacją | `/kategoria/{kategoria}/lokalizacja/{miejsce}` | Udostępnialna kombinacja z własnym canonical i noindex. Treści opisowe są redagowane na węźle. |
| Wyszukiwanie i filtry | `/szukaj?...` | Noindex, canonical wyszukiwania. Zweryfikowane kryteria są porządkowane w udostępnianych odnośnikach. |
| Stary slug | Adres przechwycony przez alias | 301 do bieżącego identyfikatora po zmianie nazwy lub połączeniu. |
| Strony puste | Publiczny katalog | Noindex do czasu pojawienia się aktywnych ofert. |

BreadcrumbList wskazuje aktualną ścieżkę. Podzielone mapy XML mają ten sam prefiks aplikacji. Ustalona kolejność i identyfikator stabilizują stronicowanie zestawu. Nowa publikacja między odsłonami może przesunąć stronę. [Strategia SEO](SEO_STRATEGY.md)
