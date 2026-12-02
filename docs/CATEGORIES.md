# Kategorie i lokalizacje

## Drzewo startowe do weryfikacji redakcyjnej

Każdy wiersz przedstawia korzeń i powiązania drugiego oraz trzeciego poziomu. Liście weryfikuje zespół treści przed udostępnieniem formularzy. Korzenie mogą również mieć parametry używane przez całą gałąź.

| Korzeń i slug | Podkategorie → przykładowe liście |
|---|---|
| Usługi · `uslugi` | Domowe → sprzątanie, pranie, złota rączka. Instalacyjne → elektryka, hydraulika, ogrzewanie. Dla firm → księgowość, IT, tłumaczenia. Transport → przeprowadzki, dostawy. |
| Budownictwo i remonty · `budownictwo-remonty` | Wykończenia → malowanie, glazura, podłogi. Budowa → stan surowy, dachy, elewacje. Projektowanie → architektura, wnętrza. Materiały → izolacje, stolarka, narzędzia. |
| Praca · `praca` | Oferty → sprzedaż, IT, logistyka, gastronomia, budownictwo. Praca dorywcza → weekendy, sezonowa. Staże → praktyki, staże. Szukam pracy → CV i dyspozycyjność bez publikacji danych wrażliwych. |
| Nieruchomości · `nieruchomosci` | Mieszkania → najem, sprzedaż. Domy → najem, sprzedaż. Komercyjne → biura, lokale, magazyny. Grunty → budowlane, rekreacyjne. Pozostałe → pokoje, garaże. |
| Motoryzacja · `motoryzacja` | Samochody → osobowe, dostawcze. Jednoślady → motocykle, skutery. Wyposażenie → części, opony, akcesoria. Serwis → detailing, mechanika. |
| Dom i ogród · `dom-ogrod` | Meble → salon, sypialnia, kuchnia. Wyposażenie → oświetlenie, dekoracje, tekstylia. Ogród → rośliny, meble, narzędzia. Wykonanie → rękodzieło, meble na wymiar. |
| Elektronika · `elektronika` | Komputery → laptopy, komponenty. Telefony → smartfony, akcesoria. Audio-wideo → telewizory, audio, aparaty. AGD → małe, duże. |
| Moda · `moda` | Odzież → damska, męska, unisex. Obuwie → codzienne, sportowe. Akcesoria → torby, biżuteria, zegarki. Na okazje → ślub, wieczorowa. |
| Dla dzieci · `dla-dzieci` | Opieka → wózki, łóżeczka. Ubrania → niemowlęce, szkolne. Zabawa → zabawki, gry, książki. Przewóz → foteliki, akcesoria. |
| Sport i hobby · `sport-hobby` | Rowery → miejskie, górskie, części. Sport → fitness, piłka, zimowy. Hobby → modelarstwo, kolekcje, instrumenty. Outdoor → camping, wędkarstwo. |
| Zwierzęta · `zwierzeta` | Akcesoria → opieka, transport. Usługi → opieka, grooming, szkolenie. Adopcje → psy, koty i inne w ramach uzgodnionej polityki. |
| Edukacja · `edukacja` | Korepetycje → matematyka, przedmioty szkolne. Języki → angielski, polski, pozostałe. Kursy → cyfrowe, zawodowe, artystyczne. Materiały → książki, pomoce. |
| Zdrowie i uroda · `zdrowie-uroda` | Uroda → fryzjer, kosmetyka, paznokcie. Aktywność → trening, wellness. Zdrowie → fizjoterapia i inne usługi pod warunkiem kwalifikacji i polityki. |
| Firmy i przemysł · `firmy-przemysl` | Wyposażenie → biura, gastronomia, handel. Maszyny → produkcja, warsztat, logistyka. B2B → dostawcy, podwykonawcy. |
| Rolnictwo · `rolnictwo` | Maszyny → ciągniki, części, sprzęt. Płody → zboża, sadownicze. Usługi → transport i usługi polowe. Dopuszczone ogłoszenia podlegają zasadom obrotu. |
| Wydarzenia · `wydarzenia` | Kultura → koncerty, wystawy. Lokalnie → targi, spotkania. Wydarzenia prywatne → obsługa, wynajem, dekoracje. |
| Turystyka · `turystyka` | Noclegi → pokoje, apartamenty. Wycieczki → miejskie, jednodniowe. Sprzęt → wypożyczalnie, wyposażenie podróżne. |
| Oddam za darmo · `oddam` | Do domu → meble, wyposażenie. Czas wolny → książki, hobby. Dla dzieci → zabawki, ubrania. Cena obowiązkowo 0 PLN. |
| Zamienię · `zamienie` | Przedmioty → dom, elektronika, kolekcje. Inne wymiany → lokalne i partnerskie. Pole „Oczekuję w zamian” wymagane. |
| Pozostałe · `pozostale` | Kolekcje → pamiątki, rzeczy nietypowe. Społeczność → ogłoszenia sąsiedzkie, zguby. Brak przypisania → kolejka do kontroli kategorii. |

## Kontrakt kategorii

- Administracja zarządza kolejnością, położeniem, slugiem, ikoną, opisem i stanem. Maksymalna głębokość początkowo 5, zakaz cykli. Przeniesienie lub zmiana slugu zapisuje historię i 301. Dezaktywacja blokuje nową publikację i kieruje aktywne oferty do ustalonej polityki przeniesienia.
- Schemat w wersji definiuje typ (tekst, liczba, boolean, opcja, zestaw, zakres), jednostkę, listę wartości, zakres, wymaganie i warunki widoczności. Po zatwierdzeniu publikacja odwołuje się do konkretnej wersji. Modyfikacja słownika tworzy wersję. Migracja starych ofert ma podgląd, raport odrzuceń i możliwość wznowienia.
- Filtr używa pola dopuszczonego przez schemat i operacji zgodnej z typem. Obowiązuje filtr zakresu cen i lokalizacji tam, gdzie ma sens. Porównanie korzysta ze wspólnej wersji mapowania atrybutów.
- Ustawienia reguł obejmują limit zdjęć i ofert, czas ważności, obowiązkową moderację, koszt publikacji, wyjątki B2B i promocje. Kolejność rozstrzygnięcia to konkretna aktywna reguła liścia i segmentu, najbliższa reguła przodka, reguła globalna. Zapis decyzji zawiera ID i wersję reguły. Cenniki mają daty wejścia i historię.
- Oferty ryzyka wymagają polityki platformy i walidacji prawnej. Moderacja może wyłączyć kategorię, typ ogłoszenia i monetyzację bez zmiany kodu. [Reguły](MONETIZATION.md) · [Polityki](SECURITY.md)

| Gałąź | Przykładowe atrybuty i filtry | Przykładowa polityka, wartości do ustalenia |
|---|---|---|
| Mieszkania | Cena PLN/mies. lub cena całkowita, powierzchnia m², pokoje, piętro, najem/sprzedaż | Limit osobny prywatny i biznesowy, promowania zależne od typu |
| Samochody | Marka/model, rok, przebieg, paliwo, typ nadwozia | Pola VIN widoczne zgodnie z polityką, osobne stawki i limit odnowień |
| Praca | Tryb, umowa, wynagrodzenie min/max brutto i okres, seniority | Reguły antydyskryminacyjne i przejrzystość wynagrodzeń po weryfikacji |
| Fachowcy | Typ pracy, dojazd, obszar, typ wyceny, obsługiwane terminy | Progi jakości, wrażliwe dane kontaktowe niepubliczne domyślnie |
| Oddam i zamienię | Stan, sposób odbioru, oczekiwana zamiana | Cena 0 PLN dla oddam, oddzielna reguła pakietów, moderacja nadużyć |

## Słownik lokalizacji

18 dzielnic to Bemowo, Białołęka, Bielany, Mokotów, Ochota, Praga-Południe, Praga-Północ, Rembertów, Śródmieście, Targówek, Ursus, Ursynów, Wawer, Wesoła, Wilanów, Włochy, Wola i Żoliborz. Miejscowości startowe do weryfikacji obejmują Legionowo, Piaseczno, Pruszków, Ząbki, Marki, Józefów, Otwock, Piastów, Ożarów Mazowiecki, Łomianki, Grodzisk Mazowiecki, Konstancin-Jeziornę i Sulejówek. Używać słownika z synonimami, kodem typu i źródłem. Dzielnice i miejsca mają stabilny slug z aliasami pisowni. Nie mylić dzielnicy z punktem adresowym. [TERYT GUS](https://eteryt.stat.gov.pl/) · [SEO](SEO_STRATEGY.md)

## Taksonomia Etapu 06

Działające drzewo w `portal/database/reference/categories.tsv` obejmuje 24 korzenie, grupy pośrednie i liście. Taksonomia odróżnia przedmioty, usługi i ofertę pracy. Etykieta o innym znaczeniu w dwóch gałęziach otrzymuje osobny slug. Kategorie Oddam i Zamienię zachowują dotychczasowe identyfikatory i przypisane rodzaje. Rodzaj ogłoszenia można również filtrować w innych gałęziach.

Ścieżki publiczne wykorzystują stabilne identyfikatory i kanoniczne slugi. `/kategorie/menu` ładuje kompaktową nawigację na żądanie. Przyjęta polityka reklam rozróżnia dopuszczenie, ograniczenie i wyłączenie. Niedozwolone treści podlegają zasadom moderacji, a nie osobnej kategorii. [Administracja](CATEGORY_ADMINISTRATION.md) · [Atrybuty](CATEGORY_ATTRIBUTES.md) · [Lokalizacje](LOCATIONS.md)
