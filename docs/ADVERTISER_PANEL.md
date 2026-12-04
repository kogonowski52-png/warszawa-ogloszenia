# Obsługa panelu reklamodawcy

Panel pod /ogloszenia/konto/reklamy/ obejmuje profile reklamodawcy, listę kampanii, bibliotekę, kalendarz, podgląd i raport kampanii. W panelu można wstrzymać emisję, zakończyć kampanię, wznowić ją w dozwolonym okresie lub skopiować parametry do osobnego zakupu. Finanse i zamówienia są współdzielone z resztą portalu.

Konto osobiste widzi własne dane. Zespół firmy otrzymuje osobne możliwości ads_read i ads_manage. Zakup wymaga billing_purchase, a faktury dziedziczą reguły finansowe. Starsze przypisania zespołowe wymagają jawnego nadania nowych możliwości. Przegląd profilu reklamodawcy nie daje dostępu do danych faktury. [Model kampanii](AD_CAMPAIGNS.md)

Powiadomienia o rezerwacji, płatności, decyzjach, nowym terminie, zwrocie i wykorzystaniu limitu trafiają do istniejącego centrum powiadomień. Granice harmonogramu sprawdza CRON. Temat Moje kampanie reklamowe ma własne preferencje, z domyślnie wyłączoną pocztą. Powiadomienia operacyjne nie wykorzystują tematu marketingowego.
