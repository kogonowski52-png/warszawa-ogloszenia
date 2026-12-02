# Uwierzytelnianie i konta

Konto prywatne lub firmowe tworzy się przez formularz pod `/ogloszenia/rejestracja`. Włącz `PORTAL_REGISTRATION` po publikacji zweryfikowanych dokumentów prawnych. Ustaw prywatnie adresy HTTPS i wersje w `PORTAL_TERMS_URL`, `PORTAL_TERMS_VERSION`, `PORTAL_PRIVACY_URL` i `PORTAL_PRIVACY_VERSION`. Każde potwierdzenie dokumentu i decyzja o dobrowolnej zgodzie są oddzielnym wpisem w MySQL.

Portal zwraca tę samą informację po poprawnej próbie rejestracji, ponownej aktywacji i odzyskaniu dostępu dla znanego lub nieznanego adresu. Pole pułapka i limity dotyczą e-maila oraz źródła żądania. Forma logowania podaje jeden komunikat przy błędnych danych lub ograniczeniu konta. Niezweryfikowane konto może poprosić o ponowną wiadomość i zakończyć sesję.

Aktywacja, zmiana adresu i reset przyjmują jednorazowy kod przez POST z CSRF. Link przekazuje kod we fragmencie URL, który przeglądarka usuwa po wypełnieniu pola. W wiadomości znajdziesz także kod do ręcznego wklejenia. MySQL przechowuje SHA-256 tokenu i termin w UTC. Aktywacja jest ważna dobę. Reset i potwierdzenie nowego adresu są ważne 30 minut. Wygenerowanie kolejnej wiadomości zastępuje ważny kod tej samej operacji. Po resecie użytkownik loguje się ponownie.

Po logowaniu sesja zmienia identyfikator. Powrót do zapamiętanej strony dotyczy adresu wygenerowanego przez serwer w obrębie tego portalu. Hasła są haszowane bcrypt. Hasło musi mieć co najmniej 12 znaków i mieścić się w 72 bajtach. Zablokowane, zawieszone i zanonimizowane konta mają unieważnione sesje i ciasteczka zapamiętania. [Bezpieczeństwo kont](ACCOUNT_SECURITY.md)

Profil, zgody, dane firmy i ustawienia dostępne są w `/ogloszenia/konto/`. Menu kolejnych modułów pojawi się wraz z ich realizacją. [Harmonogram](ROADMAP.md)
