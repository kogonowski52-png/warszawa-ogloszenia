# Ceny i polityka publikacji

Cena oferty jest odrębna od opłaty portalu. Formularz obsługuje cenę stałą, negocjowaną, od, zakres, ceny jednostkowe, wycenę indywidualną, bezpłatną i zamianę w zależności od rodzaju. Kwoty w PLN są przechowywane jako liczba groszy. Walidator wymaga właściwych końców zakresu i odrzuca kwoty w trybach bez ceny.

Polityka kategorii zawiera rodzaje, okres, limit aktywnych i darmowych ofert, wymagania moderacji oraz limity zdjęć. Wartości dziedziczone mogą mieć nadpisanie kategorii, rodzaju lub typu konta. Operator może zmieniać główne limity, rodzaje i warunki z panelu. Rozszerzenia limitu nadanego przez pakiet i rozliczenia mają osobny kontrakt. [Architektura](ARCHITECTURE.md)

Publikacja i odnowienie liczą aktualne oferty oraz darmowe publikacje z ostatnich 30 dni w transakcji blokującej konto. Płatne uprawnienie jest dopasowane do właściciela, oferty, kategorii i rodzaju. Ma datę ważności i referencję źródła, a publikacja zużywa je raz. Interfejs konta nie nadaje uprawnień. Gdy wymagane jest uprawnienie, oferta pozostaje w stanie oczekiwania. Integracja rzeczywistej płatności, abonamentów i promocji jest zakresem następnych etapów. [Cykl i stany](LISTING_LIFECYCLE.md)

Moduł pakietów może później przekazać zweryfikowane limity do `CategoryRules::policy()` przy ocenie uprawnień konta. Te same wyliczone limity mają obowiązywać przy uploadzie zdjęć i finalnej publikacji. Operacja powinna korzystać z blokady właściciela oraz jednoznacznego powiązania przydziału z ofertą, terminem i źródłem. Limit zdjęć przydzielony w pakiecie może dojść do 30 i podlega limitowi zasobów galerii oraz konta.
