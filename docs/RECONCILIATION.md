# Uzgadnianie transakcji

Administrator wybiera `Sprawdź u operatora` przy oczekującej płatności. Wynik może potwierdzić transakcję po weryfikacji wszystkich identyfikatorów albo otworzyć sprawę. Niepewna rejestracja bez identyfikatora PayU wymaga zestawienia stanowiska sprzedawcy. Portal wykrywa zduplikowany numer operatora, nieznane powiadomienie, spóźnioną wpłatę i sprzeczną kwotę.

Panel obsługuje znormalizowane zestawienie CSV z nagłówkiem `entry;transaction;kind;gross;fee;net;date`. Dane pochodzą z pobranego raportu operatora. Import ma 256 KiB i 500 wierszy na plik, daty `YYYY-MM-DD` i kwoty w groszach. Stanowisko, operator i środowisko są wybierane osobno. `payment` ma netto równe brutto minus prowizja. Dla `refund` i `chargeback` netto to ujemne brutto pomniejszone o prowizję. Ponowny import identycznego wiersza korzysta z klucza operatora, stanowiska, trybu i wpisu. Zmienione dane tego samego wpisu tworzą rozbieżność.

Formaty raportów stanowisk P24 i PayU wymagają mapowania z prawdziwego eksportu sandbox. Import służy uzgodnieniu przepływów i nie potwierdza samodzielnie wpłaty. Sprawa ma status, wykonawcę i szyfrowany zapis decyzji.

[Raporty](FINANCIAL_REPORTS.md) · [Bezpieczeństwo](PAYMENT_SECURITY.md)
