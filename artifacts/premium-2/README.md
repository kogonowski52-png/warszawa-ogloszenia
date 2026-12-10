# Warsaw Marketplace Premium 2.0 · galeria do akceptacji

Zrzuty pokazują działającą aplikację Laravel z tą samą bazą demonstracyjną w każdym wariancie. Wszystkie obrazy obejmują całą stronę. [Porównanie na żywo](https://400f1c2a6c4081918142d6607b1862a0--3000--preview.chatgpt.site/ogloszenia/premium/)

| Wariant | Widok | 1920 × 1080 | 390 × 844 |
|---|---|---|---|
| A · Metropolitan Premium | Strona główna | [Zrzut](a-start-1920.jpg) | [Zrzut](a-start-390.jpg) |
| A | Wyniki ogłoszeń | [Zrzut](a-wyniki-1920.jpg) | [Zrzut](a-wyniki-390.jpg) |
| A | Szczegóły ogłoszenia | [Zrzut](a-ogloszenie-1920.jpg) | [Zrzut](a-ogloszenie-390.jpg) |
| B · Marketplace Pro | Strona główna | [Zrzut](b-start-1920.jpg) | [Zrzut](b-start-390.jpg) |
| B | Wyniki ogłoszeń | [Zrzut](b-wyniki-1920.jpg) | [Zrzut](b-wyniki-390.jpg) |
| B | Szczegóły ogłoszenia | [Zrzut](b-ogloszenie-1920.jpg) | [Zrzut](b-ogloszenie-390.jpg) |
| C · Business & Local | Strona główna | [Zrzut](c-start-1920.jpg) | [Zrzut](c-start-390.jpg) |
| C | Wyniki ogłoszeń | [Zrzut](c-wyniki-1920.jpg) | [Zrzut](c-wyniki-390.jpg) |
| C | Szczegóły ogłoszenia | [Zrzut](c-ogloszenie-1920.jpg) | [Zrzut](c-ogloszenie-390.jpg) |

## Sprawdzenie

Playwright sprawdził 45 kombinacji wariantu, widoku i rozmiaru. Rozmiary obejmowały 320 × 800, 390 × 844, 768 × 1024, 1440 × 900 i 1920 × 1080. Sprawdzono pobieranie CSS, fontów i zdjęć, szerokość dokumentu, nawigację klawiaturą, megamenu, filtrowanie, listę, mapę, galerię, ulubione i przełączanie koncepcji. W 15 kontrolach axe dla badanych widoków nie wykryto naruszeń z zestawu WCAG 2.2 AA wraz z wcześniejszymi poziomami A i AA. Pełny audyt dostępności pozostaje częścią odbioru po wyborze koncepcji. [Wynik Playwright](verification.json) · [Pomiary portu 3000](port-3000.json)

Zrzuty powstały przez lokalną bramkę HTTPS z tą samą wersją podglądu i bazą MySQL. Osobna próba przez nasłuch podglądu Cloud potwierdziła poprawne adresy HTTPS i HTTP 200 dla zasobów wszystkich trzech wariantów. Działa również dotychczasowy podgląd Etapu 13 pod `/ogloszenia/`.

Zaliczono 116 testów regresji koncepcji A–D. [Instrukcja uruchomienia](../../prototypes/premium-2/README.md)
