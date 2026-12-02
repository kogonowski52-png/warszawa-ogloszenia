# Role i uprawnienia

| Rola | Zakres Etapu 04 |
|---|---|
| Użytkownik prywatny, użytkownik firmowy | Konto i własne dane. Konto firmowe ma odrębną kartę danych przedsiębiorstwa. |
| Reklamodawca | Dodatkowa rola biznesowa, łączona np. z użytkownikiem firmowym. Operacje kampanii są w harmonogramie dalszych etapów. |
| Moderator, redaktor, księgowość | Dostęp do pulpitu chronionego przez 2FA. Funkcje odpowiednich modułów pojawią się w kolejnych etapach. |
| Obsługa klienta | Pulpit i przegląd kont bez kontaktu prywatnego. |
| Administrator | Użytkownicy, status i sesje, role biznesowe, kolejka, ustawienia techniczne i audyt. |
| Superadministrator | Zakres administratora, zarządzanie chronionymi rolami i indywidualnymi delegacjami. |

Laravel rozstrzyga osobno dostęp do panelu, odczyt kont, odczyt prywatnego kontaktu, statusy, sesje, role, delegacje, kolejkę, audyt i ustawienia. Suma uprawnień pochodzi z ról i jawnych delegacji. Serwer sprawdza aktualny stan aktora, wersję sesji, uprawnienie i zakres konta przy każdej zmianie. Operacja sama na sobie jest odrzucana. Nadanie superadministratora wymaga aktywnego konta z potwierdzonym adresem i skonfigurowanym TOTP.

Panel wymaga 2FA, a operacje zapisu wymagają ponownego potwierdzenia tożsamości i uzasadnienia. Transakcje zapisu używają wspólnej blokady rekordu roli superadministratora, żeby zachować co najmniej jedno skutecznie dostępne konto. Zmiana ról, indywidualnych uprawnień lub statusu kończy sesje i unieważnia zapamiętanie. [Model relacji](DATABASE.md) · [Bezpieczeństwo kont](ACCOUNT_SECURITY.md)
