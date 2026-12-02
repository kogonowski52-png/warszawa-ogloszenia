# Konfiguracja Google OAuth

1. W Google Cloud wybierz projekt dla portalu i skonfiguruj Google Auth Platform. Uzupełnij ekran zgody, domenę aplikacji, publiczne informacje kontaktowe i zweryfikowane dokumenty. Na środowisku testowym ogranicz dostęp do wybranych testerów.
2. Utwórz identyfikator OAuth typu **Aplikacja internetowa**. Dla produkcji wpisz dokładny URI przekierowania `https://warszawa-uslugi.pl/ogloszenia/logowanie/google/powrot`. Testowej aplikacji nadaj własny URI wyliczony z jej `APP_URL`. Adres zawiera prefiks jeden raz.
3. Tylko w prywatnym `.env` ustaw `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` oraz `GOOGLE_ENABLED=true`. Potwierdź dostęp wychodzący HTTPS do punktów Google i zgodność czasu systemowego. W polu logowania przycisk pojawi się po poprawnej konfiguracji.
4. Sprawdź logowanie, odmowę zgody, rezygnację i drugi krok dla konta z 2FA. Sprawdź powiązanie zweryfikowanej tożsamości z istniejącym kontem z poziomu ustawień po reautoryzacji.

Portal używa Socialite, stanowego OAuth, PKCE i zweryfikowanego e-maila z Google. Dopasowanie e-maila istniejącego konta wymaga osobnego zalogowania i świadomego powiązania. Login po powiązaniu korzysta ze stabilnego identyfikatora Google. Konto z samym Google musi ustawić hasło przed odłączeniem. Google wyłącza się flagą `GOOGLE_ENABLED=false`. Przed zmianą zapewnij posiadaczom kont z samym OAuth możliwość ustawienia hasła lub odzyskania go przez zweryfikowany adres.

CI używa kontrolowanych odpowiedzi Socialite i weryfikuje odrzucenie niewłaściwego stanu. Połączenie z prawdziwym projektem Google wymaga próby na oddzielnym koncie i skonfigurowanej domenie testowej. [Dokumentacja Google OAuth](https://developers.google.com/identity/protocols/oauth2/web-server)
