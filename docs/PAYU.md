# PayU OpenPayU 2.1

Adapter wykorzystuje `secure.snd.payu.com` dla sandbox i `secure.payu.com` dla produkcji. Token dostępu OAuth 2 jest zaszyfrowany w cache i ma ograniczony czas życia. Konfiguracja obejmuje ID POS, sekret klienta OAuth i drugi klucz MD5. Przekierowanie jest sprawdzane przed zapisaniem.

| Operacja | Kontrakt |
|---|---|
| OAuth | `POST /pl/standard/user/oauth/authorize` z `grant_type=client_credentials`. |
| Zamówienie | `POST /api/v2_1/orders`, kwota jako ciąg groszy i `extOrderId`. Klient HTTP odczytuje JSON odpowiedzi 302 bez automatycznego podążania za przekierowaniem. |
| Powiadomienie | `OpenPayU-Signature`, `MD5(raw body + second key)`, porównanie w stałym czasie. |
| Odczyt | `GET /api/v2_1/orders/{orderId}`. Portal potwierdza wpłatę przy stanie `COMPLETED` i zgodnej tożsamości zamówienia. |
| Zwrot | `POST` i `GET /api/v2_1/orders/{orderId}/refunds` z `extRefundId`. `FINALIZED` pozwala rozliczyć zwrot po zgodności kwoty i waluty. |

Weryfikacja źródeł 4 grudnia 2026 obejmowała oficjalny SDK PayU EMEA w commicie `3da9e0d` z 18 września 2026. Strona deweloperska zwróciła `CONNECT 403`. Próba w rzeczywistym sandbox powinna objąć hosted checkout, automatyczny odbiór płatności i wszystkie statusy zwrotu skonfigurowane dla aktywnego POS.

[Dokumentacja PayU](https://developers.payu.com/europe/pl/) · [Oficjalny SDK](https://github.com/PayU-EMEA/openpayu_php/tree/3da9e0d02b980e0c6dd9e40adc9a600771aad063)
