# Zamówienia i finanse reklam

Pozycja finance_items i zamówienie przechowują niezmienne wartości ceny, podatku, rabatu i kontraktu kampanii. Po zweryfikowaniu płatności ważna rezerwacja otrzymuje potwierdzenie. Realizacja korzysta z FinanceWork i istniejącego generatora dokumentów sprzedaży. Kampanii nie emituje sam status przelewu. Wymagana jest osobno zatwierdzona kampania i zgodny materiał.

Zwrot używa istniejącej ścieżki zamówienia i korekt. Zatwierdzony pełny zwrot zamyka rezerwację. Częściowy zwrot wstrzymuje emisję i tworzy sprawę do ustalenia świadczenia. Spóźniona płatność zachowuje księgowanie i trafia do ręcznej sprawy. Operator ustala warunki z klientem, korzysta z historii zamówienia i może przeprowadzić zwrot. Obsługa może zaproponować inny termin. Reklamodawca akceptuje go w panelu, a aplikacja potwierdza rezerwację po ponownej kontroli pojemności. Pierwotna pozycja zamówienia zachowuje cenę i dane historyczne. [Bramki produkcyjne](PRODUCTION_PAYMENT_CHECKLIST.md)
