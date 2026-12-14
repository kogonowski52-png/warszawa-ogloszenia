# Właściciel publikacji bez konta

Ogłoszenie i zlecenie wskazują właściciela przez jedną relację z kontem albo z `guest_publication_owners`. MySQL sprawdza wzajemne wykluczanie obu relacji. Starszy szkic zlecenia z `guest_digest` ma oddzielny warunek integralności ograniczony do stanu `draft`. Potwierdzenie adresu dotyczy konkretnej publikacji i zapisuje czas obok wersji regulaminu.

```mermaid
erDiagram
    USERS o|--o{ LISTINGS : jest_wlascicielem
    GUEST_PUBLICATION_OWNERS o|--o{ LISTINGS : jest_wlascicielem
    USERS o|--o{ SERVICE_REQUESTS : jest_wlascicielem
    GUEST_PUBLICATION_OWNERS o|--o{ SERVICE_REQUESTS : jest_wlascicielem
    GUEST_PUBLICATION_OWNERS ||--o{ GUEST_PUBLICATION_TOKENS : potwierdza
    GUEST_PUBLICATION_OWNERS ||--o{ GUEST_PUBLICATION_AUDIT : ma_historie
    GUEST_PUBLICATION_OWNERS ||--o{ GUEST_PUBLICATION_THREADS : rozmawia
    GUEST_PUBLICATION_THREADS ||--o{ GUEST_PUBLICATION_MESSAGES : zawiera
    GUEST_PUBLICATION_OWNERS o|--o{ FINANCE_ORDERS : jest_nabywca
    USERS o|--o{ FINANCE_ORDERS : jest_nabywca
    FINANCE_ORDERS ||--o{ FINANCE_ITEMS : utrwala
    FINANCE_ORDERS ||--o{ FINANCE_DOCUMENTS : rozlicza
```

Współdzielony kreator korzysta z istniejących reguł kategorii, galerii, rewizji, indeksu wyszukiwarki i moderacji. Blokada właściciela serializuje ogłoszenia oraz limity. Publikacja zlecenia blokuje właściciela i zlecenie przed decyzją. Operacje względem firmy w giełdzie zachowują kolejność zlecenie, firma, przydział. Podczas zmiany właściciela moduły ponownie sprawdzają zakres na zablokowanym wierszu.

Limit ogłoszeń liczy istniejące cykle bez względu na stan ogłoszenia. Zlecenie liczy się po pierwszej publikacji. Indeksy obsługują dostęp według właściciela, ważność sekretu, oczekujące szkice i zdarzenia. Wygasłe dane techniczne usuwa CRON w małych partiach.

[Diagramy fizyczne](DATABASE.md) · [Przypisanie do konta](GUEST_ACCOUNT_MERGE.md) · [Aktualizacja](UPGRADE_STAGE_14_TO_14_1.md)
