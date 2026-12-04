# Stany płatności, sprzedaży i realizacji

| Obszar | Główna ścieżka | Zdarzenia wyjątkowe |
|---|---|---|
| Zamówienie | `pending → verifying → paid → fulfilled` | `cancelled`, `expired`, `review`, `partially_refunded`, `refunded`. |
| Płatność | `registering → unknown → open → captured` | `unknown` obejmuje rozpoczęcie rejestracji i niepewny wynik. Odwołanie potwierdzone przez API daje `cancelled`. |
| Realizacja | `waiting → queued → done` | `review` przy wpłacie po terminie. W przejściowej awarii przydziału kolejka zachowuje opłacone zamówienie. |
| Zwrot | `requested → approved → sending → pending → confirmed` | Odrzucenie zwalnia rezerwację. Nieznany wynik pozostawia rezerwację i wymaga wyjaśnienia. |
| Dokument KSeF | `queued → opening → sending → closing → checking → upo → accepted` | `rejected` i `review` pozostają do rozpatrzenia. |

Zdarzenie operatora zapisane po uwierzytelnieniu trafia do kolejki weryfikacji. Status przeglądarki nie prowadzi do przejścia `captured`. Duplikaty w rejestrze mają unikalny klucz. Stany zależą od aktualnych danych operatora i transakcji MySQL, co chroni przed zmianą zakończonego rozliczenia przez spóźnione żądanie.

[Webhooki](PAYMENT_WEBHOOKS.md) · [Zwroty](REFUNDS.md) · [KSeF](KSEF_20.md)
