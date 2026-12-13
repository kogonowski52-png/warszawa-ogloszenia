# Pulpit administracyjny

Pulpit pokazuje bieżący stan portalu i zdarzenia w wybranym okresie. Użytkownik może wybrać dzień, tydzień, ostatnie 30 dni, miesiąc kalendarzowy albo własny zakres do 93 dni. Wskaźniki okresowe porównują zakres z poprzednim zakresem o tej samej długości.

Trendy rejestracji, publikacji, firm i zleceń korzystają z czasów UTC pogrupowanych na dni lokalne z uwzględnieniem zmiany czasu. Dane finansowe używają gotowych agregatów Etapu 11. W podglądzie są to agregaty testowe. Raport emisji pobiera widoczność i kliknięcia własnych reklam z bieżącej generacji agregatów. Wykresy mają tabelę wartości i stan pusty.

CRON liczy widoczne ogłoszenia, wygasania, opublikowane firmy i aktywne zlecenia według ich publicznych projekcji. Odczyt podczas przebudowy korzysta z ostatniego zakończonego pomiaru i pokazuje jego czas. Małe bazy bez gotowego pomiaru korzystają z ograniczonego, bieżącego odczytu. [Benchmark](ADMIN_BENCHMARK.md)

Wyniki są buforowane przez dwie minuty osobno dla zakresu i zestawu uprawnień. Zmiana ról wpływa na dostęp w kolejnym żądaniu. Podsumowania nie pobierają prywatnych rozmów ani danych klientów. [Nawigacja](ADMIN_NAVIGATION.md) · [Uprawnienia kont](ACCOUNT_SECURITY.md)
