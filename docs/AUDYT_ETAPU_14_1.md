# Audyt Etapu 14.1

Punktem wyjścia jest `2170b1758219bd346d29a4be3f4c1b9df3286629` z PR #14. Zmiany Etapu 14.1 przechodzą odbiór w osobnym Draft PR #15. Historia wdrożenia i status kontroli są widoczne na przypisanym commicie. [Draft PR](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/15)

Zakres obejmuje właściciela gościa, obieg ogłoszeń, zlecenia, wiadomości, płatne świadczenia w trybie kontrolowanym, dokumenty oraz przypisanie do konta. Kontrola dostępu, reguły prywatności i retencja są opisane przy poszczególnych modułach. [Macierz](STAGE_14_1_ACCEPTANCE_MATRIX.md) · [Bezpieczeństwo](GUEST_SECURITY.md)

W próbie lokalnej na PHP 8.4.28 i MySQL 8.4.13 pełny PHPUnit zaliczył 126 testów i 1810 asercji. Laravel pod oboma adresami podglądu zwraca prawidłowe typy CSS oraz JavaScript. Pomiar kontrolny na 10 tys. ogłoszeń i 10 tys. zleceń potwierdził jeden cykl publikacji i jedno zamówienie przy równoległych operacjach. Pełny pomiar 500 tys. ogłoszeń i 500 tys. zleceń wykonuje workflow odbiorowy. [Kontrole bieżącego commitu](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/15/checks)

Próba rzeczywistego hostingu, poczty i dostawców jest osobną bramką wdrożeniową. Format prywatnych załączników zlecenia obejmuje obsługiwane obrazy. Dodatkowa weryfikacja SMS wymaga wyboru operatora i osobnej weryfikacji transportu. Ustawienia integracji produkcyjnych nie są częścią odbioru funkcjonalnego.

[Instrukcja aktualizacji](UPGRADE_STAGE_14_TO_14_1.md) · [Benchmark](GUEST_PUBLICATION_BENCHMARK.md)
