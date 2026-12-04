# Koszyk i checkout

Sesja zakupu jest przypisana do bieżącego konta. Koszyk ma maksymalnie pięć pozycji, do dziesięciu sztuk w pozycji oraz do trzech kodów. Dodanie tego samego SKU do tego samego ogłoszenia lub firmy aktualizuje istniejącą pozycję. Zakupy firmowe są ograniczone do jednej firmy i oddzielone od indywidualnej publikacji.

Sklep prosi o wskazanie celu, koszyk weryfikuje cenę, podatek i rabat. Checkout przyjmuje dane krajowego nabywcy, waliduje NIP przedsiębiorcy z sumą kontrolną i sprawdza jego zgodność z wybraną firmą. Osoba zamawiająca określa zakup jako prywatny albo firmowy. Dane rozliczeniowe można zapisać osobną opcją i usunąć z konta. Dane historyczne na zamówieniu są przechowywane oddzielnie i szyfrowane.

Zatwierdzenie wymaga akceptacji wersji warunków oraz jawnej prośby o rozpoczęcie świadczenia. Time-out, reklamacja i odstąpienie muszą wynikać z zatwierdzonych dokumentów sprzedawcy. Ekran zawarcia odpłatnego zamówienia używa etykiety „Zamawiam z obowiązkiem zapłaty”.

Przy zapisie aplikacja blokuje konto oraz odpowiednie rekordy, sprawdza aktualny koszyk i porównuje jego skrót z podsumowaniem. UUID operacji wymaga tego samego żądania przy wznowieniu. Odpowiedź HTTPS operatora służy wyłącznie do przekierowania, a status zewnętrzny jest sprawdzany osobno.

[Zamówienia](ORDERS.md) · [Warunki sprzedaży](PRODUCTION_PAYMENT_CHECKLIST.md)
