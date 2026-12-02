# Lokalizacje

Hierarchia techniczna obejmuje województwo, powiat, gminę, miejscowość i obszar. Warszawa jest osobno oznaczona jako miasto. Jej 18 dzielnic to formalne jednostki TERC, a Kabaty są obszarem, bez statusu dzielnicy administracyjnej. Do oferty wybiera się rzeczywiste miejsce, a w nawigacji można wejść do większej gałęzi.

Lokalizacja ma stabilny klucz, slug, źródło, identyfikator rejestru, opcjonalne punkty i metadane. Kody pocztowe można wpisać w panelu. Obszary bez wiarygodnych współrzędnych działają w filtrze listy. GeoJSON jest przewidziany w schemacie dla późniejszego redagowania geometrii.

Osobny panel lokalizacji obsługuje podgląd i zapis partii do 40 rekordów, eksport JSON, zmianę stanu, kolejność i łączenie duplikatów. Łączenie w transakcji przenosi oferty i profile, przepisuje robocze odwołania, zachowuje wcześniejsze adresy i archiwizuje źródło. Ścieżka dostępna jest dla dwóch liści tego samego typu po potwierdzeniu tożsamości. [Dane](LOCATION_DATA_SOURCES.md)
