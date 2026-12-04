# Zamówienia

Numer publiczny ma prefiks `WU-` i ULID. W MySQL zamówienie przechowuje właściciela, opcjonalną firmę i zakres właściciela tej firmy, kwoty PLN, okres płatności, wersję warunków i szyfrowane dane stron. Pozycje zachowują SKU, wersję produktu, wersję ceny, stawkę i zakres realizacji. Zamówienie może być prywatne lub firmowe.

W jednej transakcji zapisywane są zamówienie, jego pozycje, rezerwacja kuponu, zadanie rejestracji i audyt. Idempotencję chroni unikalna para konta oraz klucza checkout. Publikacja otrzymuje blokadę zakresu na czas otwartego zamówienia dla tego ogłoszenia. Powtórzenie strony płatności otwiera tę samą oczekującą transakcję. Domyślna ważność wynosi 30 minut.

Potwierdzona wpłata ma trwałe powiązanie z zamówieniem. Uruchamia osobno dokumenty i realizację. Wpłata po terminie uruchamia dokumenty oraz sprawę do uzgodnienia. Powiązanie zrealizowanego zakupu prowadzi do przydziału w module ogłoszeń, firm lub zleceń.

[Stany](PAYMENT_STATES.md) · [Schemat](DATABASE.md) · [Audyt](FINANCIAL_AUDIT.md)
