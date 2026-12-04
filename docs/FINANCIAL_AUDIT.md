# Rejestr zdarzeń i retencja

`finance_audit` zapisuje wykonawcę lub źródło systemowe, datę, zdarzenie i identyfikatory encji. Szczegóły techniczne zawierają ograniczony zestaw informacji, np. tryb, operator, kwotę i skutek. Wiadomość operatora jest normalizowana, a klucze uwierzytelniające oraz treść płatności zewnętrznej są wyłączone z audytu. Panel ma odczyt historii oraz osobne operacje z rozliczeń.

Każdy wynik zmieniający płatność, księgowanie, przydział i zwrot ma trwały zapis. Dokumentu i wpisu historii nie można modyfikować w interfejsie. Odtwarzanie kopii wymaga porównania identyfikatorów operatorów i dokumentów. Dziennik techniczny i dostęp do bazy mają osobną kontrolę kopii i uprawnień.

Okres przechowywania dokumentów, identyfikatorów transakcji, reklamacji i danych podatkowych wymaga akceptacji według właściwej podstawy prawnej i obowiązków administratora danych. Zadanie sprzątania użytkowników omija otwarte rozrachunki i historyczne zamówienia. Preferencje do następnych zakupów można usunąć w panelu.

[Odtwarzanie](FINANCIAL_DISASTER_RECOVERY.md) · [Zasady bezpieczeństwa](PAYMENT_SECURITY.md)
