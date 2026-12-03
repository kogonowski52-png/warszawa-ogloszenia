# Statystyki i raporty firmowe

Ruch pochodzi z otwarć publicznej wizytówki, odsłon usług i portfolio oraz kliknięć telefonu i strony. Próby deduplikują się przez skrót HMAC ważny dla dnia i zdarzenia. W przypadku ruchu anonimowego przybliżony klucz wykorzystuje adres IP i przeglądarkę bez przechowywania surowych wartości w tabeli metryk. Część robotów, podglądy i ruch właściciela są pomijane. Kliknięcie kontaktu nie potwierdza rozmowy ani zakupu.

CRON agreguje zdarzenia krótkimi partiami. Przetworzone sygnały szczegółowe są usuwane po 14 dniach, a agregaty po roku. Pozostałe wartości pochodzą z bazy rozmów, zapytań, aktualnych obserwacji i opublikowanych opinii. Średni czas pierwszej odpowiedzi jest liczony dla istniejących odpowiedzi.

Panel podstawowy pokazuje 30 dni. Pakiet z opcją analityki włącza 7, 30 i 90 dni, porównanie okresów, wykres i CSV. Strefa Europe/Warsaw wyznacza dzień. Administrator pobiera osobny CSV bez treści rozmów i danych kontaktowych. Widok zarządzania danymi firmy pozostaje ograniczony uprawnieniami.

[Źródła i metodyka pomiaru technicznego](COMPANY_BENCHMARK.md) · [Pakiety](COMPANY_ENTITLEMENTS.md)
