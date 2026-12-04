# Kopia i odtwarzanie finansów

1. Wstrzymaj sprzedaż nowych zamówień i przełącz wejście publiczne na serwisowe. Zabezpiecz snapshot bazy, prywatny `.env`, klucz aplikacji, wersję plików i graniczny znacznik czasu UTC. Kopia ma zawierać wersje schematu, dane prywatne, kolejki i rozliczenia.
2. Porównaj stan operatora od ostatniego spójnego punktu. Pobierz rozliczenia z okna awarii, uwzględniając wpłaty i zwroty przyjęte po kopii, identyfikatory nierozstrzygniętych żądań, status KSeF i już nadane numery. Zachowaj też próbkę zweryfikowanych webhooków jako rekordy w bezpiecznym rejestrze.
3. Odtwórz pliki i bazę na osobnej instancji, bez wychodzących operacji płatniczych. Zrób import raportów i dopasuj identyfikatory transakcji, klucze zamówień oraz dokumenty. Każda rozbieżność wymaga udokumentowanej decyzji przed wznowieniem CRON.
4. Sprawdź po odtworzeniu liczniki serii faktur, podwójne i brakujące wypłaty, otwarte sesje operatorów, dyspozycje zwrotów, prawa użytkowników, KSeF i dostarczanie powiadomień. Do wydania przygotuj nową kopię i test kontrolny z podpisanym powiadomieniem.

Powrót do Etapu 09 przed pierwszą rzeczywistą sprzedażą może przywrócić wspólny snapshot. Po wpłatach lub fakturach odtworzenie starego stanu wymaga uzgodnienia wszystkich późniejszych operacji finansowych i zachowania śladu audytu.

[Upgrade](UPGRADE_STAGE_09_TO_10.md) · [Uzgadnianie](RECONCILIATION.md)
