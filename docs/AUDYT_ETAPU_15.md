# Audyt Etapu 15

Bazą jest e747ee038e3e6d3b504329cd66fdf6492ccf0125 z Draft PR #15. Odbiór obejmuje wersjonowany CMS, obieg i harmonogram, obie instalacje, powiązania marketplace, sponsorów w kontrolowanej sprzedaży, newsletter, import i API. Wydajność mierzy osobny zbiór syntetyczny. Historyczny punkt odniesienia kontroli limitów miał p95 1772,558 ms.

Instalator nie zawiera artykułów demonstracyjnych, subskrybentów, tokenów ani opublikowanych dokumentów prawnych. Podpisy publikacji sponsorowanych, nadawanie wiadomości i import mają odrębne kontrole. Włączenie produkcyjnych integracji, zewnętrzna weryfikacja dokumentów i rzeczywista próba AZ.pl stanowią odrębne decyzje.

[Macierz](STAGE_15_ACCEPTANCE_MATRIX.md) · [Benchmark](CMS_BENCHMARK.md) · [Migracje](UPGRADE_STAGE_14_1_TO_15.md)

## Odtworzenie Cloud i kontrola publikacji

Gałąź etap-15-cms-portal-redakcyjny została odtworzona z opublikowanego commitu 6646068454fe0103ec503d5f545cf9d3a41b9cd3. Istniejący PR #16 pozostaje w trybie Draft. Nowy Cloud rozpoczął pracę z pustym workspace. Oba profile dostały odrębne klucze aplikacji, konta bazy, sesje i prywatne katalogi. Powstały również nowe sesje i certyfikaty oddzielnego stanowiska odbiorowego.

Skan obejmuje bieżące drzewo, rewizje osiągalne z gałęzi od podstawy Etapu 14.1, ZIP instalacyjny i katalog raportów przed publikacją. Sprawdza ścieżki środowiska, logów i kluczy oraz sygnatury poświadczeń. Kontrola wypisuje nazwy plików i reguły. Dawne poświadczenia stanowiska testowego straciły dostęp wraz z sesjami, certyfikatem i odtworzeniem baz. Wcześniejszy plik artefaktu dał się zidentyfikować przez GitHub API. Magazyn ZIP zwrócił odmowę dostępu z Cloud, więc zawartość gotowej paczki weryfikuje również niezależna lokalna próba.

[Instrukcja odtworzenia](STAGE15_PREVIEW.md) · [Draft PR #16](https://github.com/kogonowski52-png/warszawa-ogloszenia/pull/16)
