# API szkiców

W ustawieniach redakcji można włączyć API i wydać token dla zweryfikowanego autora. Użyj HTTPS i nagłówka Authorization Bearer. Zakresy draft.write, draft.read, draft.submit i topics.read ograniczają konkretne operacje. Skrót tokenu, data ważności, zakresy, konto i unieważnienie należą do danej instalacji.

| Metoda | Ścieżka w API v1 CMS | Zakres |
|---|---|---|
| POST | drafts | draft.write |
| PATCH | drafts/{id} | draft.write |
| GET | drafts/{id} | draft.read |
| POST | drafts/{id}/review | draft.submit |
| GET | topics | topics.read |

Adres bazowy obejmuje prefiks instalacji i ścieżkę /api/v1/cms. Operacja zapisu wymaga nagłówka Idempotency-Key z UUID. Ponowienie tej samej operacji zachowuje odpowiedź, a inna treść z tym samym kluczem daje konflikt. Przekazanie do weryfikacji kończy dostępny obieg automatyzacji. [Pochodzenie szkiców](CMS_AI_PREPARATION.md)
