# KSeF 2.0 i FA(3)

Źródłem kontraktu jest oficjalne repozytorium CIRFMF sprawdzone 4 grudnia 2026 według commitu `dc1b4a2` z 2 grudnia 2026. Zawiera OpenAPI, zasady uwierzytelniania, tryby szczególne i definicję XSD. Bezpośrednie próby dostępu do portalu Ministerstwa i publicznego dokumentu OpenAPI przez proxy zwróciły `CONNECT 403`. Terminy ustawowe i obowiązek danego sprzedawcy wymagają potwierdzenia przy aktywacji. [Oficjalne źródło](https://github.com/CIRFMF/ksef-docs/tree/dc1b4a21c698fef964d3ce6484012552874cb0e6)

- Krajowy dokument FA(3) jest tworzony przez XMLWriter. Kopia schematu i jego zależności znajduje się w prywatnych zasobach na licencji MIT. Import XSD wskazuje lokalny plik. Walidacja działa bez sieci.
- API rozdziela hosty testu i produkcji. Challenge oraz token KSeF są szyfrowane zgodnie z RSA-OAEP SHA-256 i MGF1 SHA-256. Klucze publiczne są pobierane z oficjalnego endpointu przez TLS i wybierane według przeznaczenia oraz dat obowiązywania. Access token i refresh token są szyfrowane w bazie oraz czyszczone po zakończeniu.
- Sesja interaktywna szyfruje XML przez AES-256-CBC z losowym kluczem i IV. Pakiet zawiera skrót i rozmiar danych jawnych oraz zaszyfrowanych. Po wysłaniu aplikacja sprawdza status, zgodność skrótu, referencję i numer faktury. UPO pobierane jest przez autoryzowane API. Korekta KSeF czeka na numer oryginału.
- Po niejednoznacznym wysłaniu aplikacja próbuje odnaleźć ten skrót w sesji. Nierozstrzygnięta operacja trafia do weryfikacji. Brak lub błąd numeru KSeF nigdy nie prowadzi do wygenerowania zastępczego numeru. QR powstaje z autentycznej odpowiedzi i skrótu XML.
- Tryby offline, awaryjne, szczególne i uwierzytelnianie podpisanym XAdES pozostają wyłączone. Podpis certyfikatem podatnika lub nowy mechanizm uwierzytelniania należy rozpatrzyć przed wygaśnięciem dopuszczalności tokenów. Nie podłączono produkcyjnego KSeF w tym etapie.

[Testy](KSEF_TESTING.md) · [Tryby offline Ministerstwa Finansów](https://github.com/CIRFMF/ksef-docs/blob/main/tryby-offline.md)
