# Model danych

## Tabele administracji Etapu 14

```mermaid
erDiagram
    USERS ||--o{ ADMIN_AUDIT_EVENTS : wykonuje
    USERS ||--o{ ADMIN_OPERATIONS : prowadzi
    USERS ||--o{ ADMIN_BACKUP_RECORDS : potwierdza
    USERS ||--o{ PORTAL_APPEARANCE_VERSIONS : zapisuje
    USERS ||--o{ PORTAL_MEDIA : przesyla
    PORTAL_INSTALLATION ||--o| PORTAL_APPEARANCE_VERSIONS : publikuje
    PORTAL_INSTALLATION ||--o| PORTAL_APPEARANCE_VERSIONS : edytuje
    PORTAL_APPEARANCE_VERSIONS o|--o{ PORTAL_APPEARANCE_VERSIONS : wywodzi
    PORTAL_MEDIA o|--o{ PORTAL_MEDIA : wersja
```

`admin_cron_runs` przechowuje przebiegi harmonogramu, a `admin_dashboard_totals` kursory i ostatnie zakończone liczniki. `admin_operations` łączy typ i identyfikator sprawy z przynależnym modułem. Finanse, zamówienia, reklamy i dowody zachowują własne tabele oraz historię. [Migracja](UPGRADE_STAGE_13_TO_14.md)

Model logiczny dla MySQL/InnoDB. Nazwy tabel i kluczy ustalają kontrakt Etapu 03. Migracje i weryfikowany plik SQL będą jednym łańcuchem wersji. Identyfikator wewnętrzny `BIGINT UNSIGNED`, stabilne publiczne `ULID` z unikalnym indeksem, FK jawne, `DATETIME(6)` w UTC. Tekst `utf8mb4`, uporządkowana normalizacja polskich nazw, pola kodów, identyfikatorów i hashy z binarną kolacją. Kwoty w groszach jako liczby całkowite, `currency CHAR(3)`, plany ceny z VAT, netto, brutto i walutą jako niezmienny snapshot. Podpisy i dokładne dane finansowe korzystają z kontraktu operatora.

## Relacje

```mermaid
erDiagram
  USERS ||--o{ LISTINGS : wystawia
  USERS ||--o{ COMPANY_MEMBERS : uczestniczy
  COMPANIES ||--o{ COMPANY_MEMBERS : udziela_dostepu
  COMPANIES o|--o{ LISTINGS : firmowe
  CATEGORIES ||--o{ CATEGORY_SCHEMA_VERSIONS : wersjonuje
  CATEGORY_SCHEMA_VERSIONS ||--o{ LISTING_REVISIONS : waliduje
  LISTINGS ||--o{ LISTING_REVISIONS : przechowuje
  LOCATIONS ||--o{ LISTINGS : lokalizuje
  CONVERSATIONS ||--o{ MESSAGES : zawiera
  ORDERS ||--|{ ORDER_ITEMS : rozlicza
  ORDERS ||--o{ PAYMENT_ATTEMPTS : przyjmuje
  PAYMENT_ATTEMPTS ||--o{ PAYMENT_EVENTS : uzgadnia
  ORDER_ITEMS ||--o{ ENTITLEMENTS : przyznaje
  AD_CAMPAIGNS ||--o{ AD_RESERVATIONS : rezerwuje
  AD_PLACEMENTS ||--o{ AD_RESERVATIONS : alokuje
  MODERATION_CASES ||--o{ MODERATION_DECISIONS : zapisuje
```

## Tabele domenowe

PK i kolumny audytowe są domyślne. W tabeli wskazano istotne relacje, indeksy i ograniczenia.

| Obszar | Tabele i pola kluczowe | Ograniczenia i dostęp |
|---|---|---|
| Tożsamość | `users(email_normalized, verified_at, status, password_hash, account_type)`, `user_profiles(user_id, display_name, public_id, home_location_id)`, `oauth_identities(user_id, provider, subject)`, `totp_credentials`, `recovery_codes`, `phone_verifications` | Unikalny e-mail i (provider, subject). TOTP szyfrowane, kody zapasowe haszowane, krótkie TTL weryfikacji telefonu. |
| RBAC | `roles`, `permissions`, `role_permissions`, `user_roles`, `company_members(company_id, user_id, role, status)`, `advertiser_members` | Unikalne pary wiązań. Brak dziedziczenia uprawnień poza przyznaną organizację. |
| Prywatność | `consent_receipts(user_id?, pseudonym, purpose, state, policy_version, collected_at)`, `user_blocks(actor_id, target_id)`, `privacy_requests`, `activity_events` | Indeks użytkownik/czas; odtworzenie i cofnięcie zgody. Roli finansów i moderatora udostępniać wyłącznie potrzebne pola. |
| Kategorie | `categories(parent_id?, slug, path, active, sort_order)`, `category_paths(ancestor_id, descendant_id, depth)`, `category_schema_versions(category_id, version, status)`, `attribute_definitions(key, type, unit)`, `category_attributes(schema_id, attribute_id, required, filterable, validation, sort_order)`, `attribute_options`, `category_policies(category_id, effective_from, limits, payment_rule_id)` | Uzgodnione unikalne slugi tras, zakaz cykli po blokadzie zmian drzewa, unikalne pary indeksu ścieżek i zablokowane użyte schematy. |
| Lokalizacje | `locations(parent_id?, kind, teryt_code?, slug, name, center_lat, center_lon, public_searchable)`, `location_aliases`, `location_paths` | Utrwalony TERYT/licencja, unikalny slug publiczny w ustalonym typie, indeksy rodzic i znormalizowana nazwa. Źródło i data aktualizacji w metadanych. |
| Oferty | `listings(public_id, owner_id, company_id?, category_id, location_id, status, availability, live_revision_id?, draft_revision_id?, published_at, expires_at)`, `listing_revisions(listing_id, schema_id, title, slug, body, price_minor, price_kind, edit_version)`, `listing_events` | Indeksy (status, category_id, published_at, id), (status, location_id, published_at, id), (status, expires_at, id), (owner_id, status, id). Wersja edycji i blokada publikacji przy przejściu stanu. |
| Atrybuty i wyszukiwanie | `revision_attributes(revision_id, attribute_id, encoded_value)`, `listing_search(listing_id, category_id, location_id, keywords, price_minor, published_at, lat, lon, popularity_score)`, `listing_attribute_numbers`, `listing_attribute_options`, `listing_attribute_flags` | FULLTEXT i indeksy per faktyczny filtr (attribute_id, value, listing_id). Wartości wielokrotne z kluczem (listing_id, attribute_id, option_id). Kanoniczna rewizja jest źródłem prawdy. |
| Media | `media_assets(owner_id, scope, mime, state, bytes, width, height, checksum, private_key)`, `media_variants(asset_id, variant, width, height, public_key?)`, `listing_media(revision_id, asset_id, position, alt)`, `company_media`, `job_media`, `ad_creative_media` | Losowe klucze, pary FK, pozycje unikalne w rewizji, brak publicznego odczytu pliku źródłowego. |
| Powracanie | `listing_favorites(user_id, listing_id)`, `saved_searches(user_id, query_version, filters, alerts_enabled)`, `saved_search_deliveries`, `comparison_items(user_id, listing_id, category_id)` | Deduplikacja par, limit przed zapisem, usunięcie lub anonimizacja powiązań prywatnych po żądaniu. |
| Import/eksport | `import_batches(actor_id, input_asset_id, state, cursor, checksum)`, `import_rows(batch_id, row_number, state, error_code)`, `export_requests(actor_id, scope, state, expires_at, result_asset_id)` | (batch_id, row_number) unikalne; wznawianie idempotentne, dane prywatne i TTL. |
| Rozmowy | `conversations(public_id, listing_id?, lead_id?, job_id?, updated_at)`, `conversation_members(conversation_id, user_id, last_read_id, unread_count)`, `messages(conversation_id, author_id, client_message_id, body, created_at)`, `notifications`, `notification_preferences` | Członkostwo i blokada kontrolowane przy każdej operacji. (conversation_id,id) oraz unikalne (conversation_id,author_id,client_message_id). Powiadomienia z deduplikacją zdarzenia. |
| Firmy | `companies(public_id, slug, legal_name, nip?, verification_state, published_at)`, `company_profiles`, `company_services`, `company_service_areas`, `opening_hours`, `opening_exceptions`, `portfolio_items`, `company_verifications`, `leads(company_id, requester_id, condition, source)` | Odrębne dane publiczne i dokumenty weryfikacji. Godziny lokalne z wyjątkami daty, daty wyjątków w Warszawie. HMAC znormalizowanego NIP do wykrycia konfliktu, wyjątkowe profile wiązane ręcznie. |
| Opinie i reputacja | `reviews(author_id, company_id?, seller_id?, eligibility_ref, state, score)`, `review_responses(review_id, company_member_id, body)`, `reputation_snapshots` | Unikalna opinia dla dowodu interakcji i autora, jedna odpowiedź firmy z historią moderacji. Agregacja tylko dopuszczonych opinii. |
| Zlecenia | `job_requests(public_id, requester_id, category_id, location_id, budget_minor?, due_at, status)`, `job_bids(job_id, bidder_id, company_id?, state, price_minor?)`, `job_assignments(job_id, bid_id, selected_by)` | Unikat `job_id` w wyborach przy pojedynczej realizacji, budżet chroniony odrębnymi uprawnieniami jeżeli prywatny. |
| Zaufanie | `moderation_cases(public_id, reason, priority, state, target_kind, entitlement_context)`, `reports(case_id, reporter_id?, channel, evidence_asset_id?)`, `moderation_decisions`, `appeals`, `admin_audit_events(actor_id, action, entity_ref, safe_diff, correlation_id)` | Źródło i dowód poza publiczną prezentacją. Tabele łączące cele ze sprawami według typu i z FK. Zapis audytu bez kluczy, treści rozmów i danych kart. |
| Taryfy i limity | `products`, `price_versions(product_id, amount_minor, tax_rule_id, starts_at, ends_at, revision)`, `product_bundles`, `quota_buckets(owner_id, policy_id, period_start, capacity, used)`, `quota_movements`, `discount_codes`, `discount_redemptions`, `referrals` | Blokada wiersza licznika, księga ruchów z kluczem operacji, historia ceny bez nadpisania. Jedno rozliczenie nagrody za spełniony warunek. |
| Zamówienia | `orders(public_id, buyer_id, state, currency, total_minor, expires_at)`, `order_items(order_id, product_id, quantity, pricing_snapshot, target_public_id)`, `entitlements(order_item_id, holder_id, type, units, starts_at, expires_at)`, `entitlement_movements`, `subscriptions`, `subscription_periods`, `listing_promotions` | Klucz (order_item_id,type, holder_id) dla wykonania pozycji, transakcyjna konsumpcja części pakietu i historia. |
| Płatności | `payment_attempts(order_id, provider, merchant_ref, external_ref?, state, amount_minor)`, `payment_events(provider, event_key, payload_hash, received_at, processed_at, state)`, `ledger_entries(order_id, operation_key, account, signed_amount_minor, effective_at)`, `refunds(payment_attempt_id, request_key, amount_minor, state)`, `reconciliation_runs` | Unikalne (provider,merchant_ref), (provider,external_ref), (provider,event_key), (operation_key,account). Projekcja księgi uzgadniana z PSP, źródła nieedytowalne. |
| Faktury | `invoice_requests(order_id, source_key, legal_snapshot, state)`, `invoices(number?, external_ref?, storage_asset_id?, currency, amount_minor, issued_at)`, `invoice_corrections` | Unikalny klucz źródła, ograniczony dostęp, wersjonowane korekty. Retencja ustalona po ocenie prawnej. |
| Reklamy | `advertisers`, `ad_placements(key, format, capacity, devices, active)`, `ad_campaigns(advertiser_id, order_id?, state, starts_at, ends_at)`, `ad_reservations(campaign_id, placement_id, starts_at, ends_at, expires_at, state)`, `placement_inventory(placement_id, bucket_start, used)`, `ad_creatives`, `ad_targets`, `ad_events`, `ad_daily_metrics` | Unikat na slocie/koszyku czasu oraz zdarzeniu, rezerwacja z blokadą w kolejności czasowej. Wersje kreacji, zakres zasłonięcia i fallback. |
| Redakcja, SEO | `cms_pages`, `cms_revisions`, `articles`, `site_menus`, `menu_entries`, `email_templates`, `newsletter_subscriptions`, `newsletter_deliveries`, `seo_overrides`, `seo_landing_pages`, `redirects(old_path, new_path, status)`, `sitemap_batches` | Zapis publikacji i wersji, unikalna ścieżka w portalu, zapobieganie pętlom. Serializacja XML poza gorącą ścieżką. |
| Analityka i AI | `analytics_events(event_key, type, subject_ref, occurred_at)`, `analytics_daily_metrics`, `ai_requests(user_id, intent, provider, model, cost_units, state)`, `ai_budget_reservations`, `ai_suggestions` | Deduplikacja, partycjonowanie logiczne i szybka retencja przez indeks daty, bez surowych danych prywatnych w licznikach. |
| Operacje | `settings_versions`, `outbox_events`, `processed_jobs`, `jobs`, `failed_jobs`, `cron_leases`, `backup_records`, `deployments`, `migrations` | Kolejka z indeksem (queue, reserved_at, available_at, id), lease atomowy z wygaśnięciem i właścicielem. Brak sekretów i pełnych payloadów w metadanych diagnostycznych. |

## Zmiany stanu i integralność

- Oferta `draft → submitted → approved → published → expired/archived`. Decyzje `changes_requested`, `rejected`, `suspended` oraz warunek opłaty trzymane jawnie. Modyfikacja opublikowanej oferty tworzy rewizję i aktualizuje live pointer po decyzji. Zgłoszenie bezpieczeństwa może natychmiast usunąć widoczność.
- Zamówienie może zostać `pending → paid → fulfilled` albo anulowane. Zwroty są osobnymi operacjami. Przejście płatności do stanu zaksięgowanego wymaga zweryfikowanego zdarzenia i kwot. Wiersz zamówienia blokowany podczas przejścia, a zapis księgowy i zdarzenie outbox są w tej samej transakcji.
- Rezerwacje w kampanii używają półotwartych przedziałów `[start_at,end_at)` w UTC. Współbieżność rezerwacji i rozliczanie odbywają się na blokowanych koszykach inwentarza. Czas Warszawy pokazywany w panelu z uwzględnieniem zmiany czasu.
- Stosować usuwanie logiczne tam, gdzie wymaga go proces i FK, oraz osobno zaplanować anonimizację/retencję. Kasowanie konta wymaga działania kaskady domenowej, przechowania prawnie wymaganych dokumentów i wycofania publicznych projekcji. Trwałe kasowanie z sesją audytu i harmonogramem kopii.
- Eksport, transfer i odtworzenie muszą zapewnić zgodność DB + media oraz stan migracji. Indeksy weryfikować na danych skali planowanej dla AZ.pl i przez `EXPLAIN ANALYZE`. Rotacja logów i agregacja ograniczają narastanie tabel.

[Cennik i księgowanie](MONETIZATION.md) · [Płatności](PAYMENTS.md) · [Testy](TESTING.md)

## ERD fizyczny Etapu 03

```mermaid
erDiagram
  USERS ||--o{ ROLE_USER : czlonkostwo
  ROLES ||--o{ ROLE_USER : rola
  ROLES ||--o{ PERMISSION_ROLE : zestaw
  PERMISSIONS ||--o{ PERMISSION_ROLE : uprawnienie
  USERS ||--o{ LISTINGS : wlasciciel
  CATEGORIES ||--o{ LISTINGS : klasyfikuje
  LOCATIONS ||--o{ LISTINGS : lokalizuje
  CATEGORIES o|--o{ CATEGORIES : nadrzedna
  LOCATIONS o|--o{ LOCATIONS : nadrzedna
```

| Migracja | Faktyczne tabele i ograniczenia |
|---|---|
| `2026_12_02_000001_create_identity_tables` | `users`, `roles`, `permissions`, `role_user`, `permission_role`. Unikalne e-mail i slugi, FK i klucze złożone na powiązaniach. |
| `2026_12_02_000002_create_catalog_tables` | `categories`, `locations`, `listings`. FK do właściciela, położenia i kategorii, unikalny ULID, FULLTEXT tytułu/opisu oraz indeksy publikacji i filtrów. |
| `2026_12_02_000003_create_runtime_tables` | `cache`, `cache_locks`, `jobs`, `failed_jobs`, `audit_events`. Klucze dzierżaw, indeks pobierania kolejki i unikalny klucz zdarzenia. |

Ceny z bieżącego katalogu to `price_grosze` jako nieujemna liczba całkowita. Daty w bazie oraz sesja połączenia mają UTC. Interfejs prezentuje daty w Europe/Warsaw. ORM ogranicza wyniki i wstępnie pobiera relacje. Seeder aktualizuje tylko słowniki kategorii, lokalizacji i ról. Paczka importuje znaczniki migracji i te słowniki. Zawartość ofert, użytkowników i kolejki pozostaje pusta po instalacji.

Docelowy model z wcześniejszych sekcji zachowuje profile, firmy, atrybuty, zdjęcia, ulubione, rozmowy, powiadomienia, opinie, zgłoszenia, zamówienia, płatności, faktury, pakiety, abonamenty, promocje, powierzchnie reklamowe, kampanie i statystyki. CMS, SEO, zgody, ustawienia i rozwinięcie audytu oraz harmonogramu będą rozszerzane w etapach ich modułów.

## ERD fizyczny Etapu 04

`2026_12_02_000004_create_account_security.php` rozszerza istniejące `users` bez podmiany ID. Pliki `04-accounts-schema.sql` i `04-accounts-seed.sql` są wspólnym źródłem migracji Laravel i aktualizacji przez phpMyAdmin. `users.public_id` jest unikalny, a logika sesji używa `auth_version`. Pola dat biznesowych pozostają w UTC.

```mermaid
erDiagram
    USERS ||--o| USER_PROFILES : ma
    LOCATIONS o|--o{ USER_PROFILES : preferowana
    USERS ||--o| COMPANY_PROFILES : posiada
    USERS ||--o{ OAUTH_IDENTITIES : laczy
    USERS o|--o{ SESSIONS : uwierzytelnia
    USERS ||--o{ ACCOUNT_TOKENS : wykorzystuje
    USERS ||--o{ RECOVERY_CODES : odzyskuje
    USERS ||--o{ USER_CONSENTS : rejestruje
    USERS o|--o{ ACCOUNT_EVENTS : aktor
    USERS o|--o{ ACCOUNT_EVENTS : przedmiot
    USERS ||--o| ACCOUNT_CLOSURES : zamyka
    USERS ||--o{ PERMISSION_USER : otrzymuje
    PERMISSIONS ||--o{ PERMISSION_USER : deleguje
    USERS o|--o| IDENTITY_INSTALLATIONS : inicjuje
```

| Obszar | Klucze i integralność |
|---|---|
| Profile | Jeden rekord na użytkownika, lokalizacja z FK, NIP unikalny, osobny status firmy. |
| OAuth, tokeny, 2FA | Unikalny dostawca i identyfikator oraz jedno powiązanie dostawcy na użytkownika. Jedna aktywna operacja tokenowa danego typu, jeden hash na kod odzyskiwania, zaszyfrowany sekret TOTP i zapis wykorzystanego kroku. |
| Sesje | PK identyfikatora oraz indeks użytkownik i aktywność. Ładunek szyfrowany, adres IP pomijany. |
| Zgody, rejestry i zamknięcie | Chronologiczne decyzje, wycofania, dwa odwołania użytkowników audytu, techniczny zapis anonimizacji. |
| Role i instalacja | Istniejące role i uprawnienia zachowane. Dodany pivot indywidualnych delegacji i pojedynczy rekord instalatora. |

[Procedura aktualizacji](UPGRADE_STAGE_03_TO_04.md) · [Prywatność danych](USER_DATA_PRIVACY.md)

## ERD fizyczny Etapu 05

`2026_12_02_000005_expand_listings.php` rozszerza `listings` i dodaje dziesięć tabel. Identyfikatory, dotychczasowe media i powiązania właściciela pozostają w tych samych rekordach. Pliki `05-listings-schema.sql` i `05-listings-seed.sql` zasilają migrację i SQL aktualizacji. [Aktualizacja](UPGRADE_STAGE_04_TO_05.md)

```mermaid
erDiagram
    USERS ||--o{ LISTINGS : posiada
    COMPANY_PROFILES o|--o{ LISTINGS : wystawia
    CATEGORIES ||--o{ LISTINGS : grupuje
    LOCATIONS o|--o{ LISTINGS : lokalizuje
    CATEGORIES ||--o| CATEGORY_LISTING_RULES : definiuje
    LISTINGS ||--o{ LISTING_IMAGES : przechowuje
    LISTING_IMAGES o|--o{ LISTINGS : okladka
    LISTINGS ||--o{ LISTING_REVISIONS : wersjonuje
    USERS o|--o{ LISTING_REVISIONS : tworzy
    LISTINGS ||--o{ LISTING_EVENTS : rejestruje
    USERS o|--o{ LISTING_EVENTS : wykonuje
    LISTINGS ||--o{ LISTING_PUBLICATION_GRANTS : otrzymuje
    USERS ||--o{ LISTING_PUBLICATION_GRANTS : posiada
    CATEGORIES ||--o{ LISTING_PUBLICATION_GRANTS : ogranicza
    LISTINGS ||--o{ LISTING_PUBLICATIONS : publikuje
    USERS ||--o{ LISTING_PUBLICATIONS : rozlicza_limit
    CATEGORIES ||--o{ LISTING_PUBLICATIONS : okresla_zakres
    LISTING_REVISIONS o|--o{ LISTING_PUBLICATIONS : materializuje
    LISTING_PUBLICATION_GRANTS o|--o| LISTING_PUBLICATIONS : zuzywa
    LISTINGS ||--o{ LISTING_FAVORITES : zapisuje
    USERS ||--o{ LISTING_FAVORITES : obserwuje
    LISTINGS ||--o{ LISTING_REPORTS : otrzymuje
    USERS o|--o{ LISTING_REPORTS : zglasza
    USERS o|--o{ LISTING_REPORTS : rozpatruje
    LISTINGS ||--o{ LISTING_DAILY_STATS : agreguje
    USERS ||--o{ LISTING_IMPORTS : przygotowuje
```

| Obszar | Zapis i kontrola |
|---|---|
| Ogłoszenie | Roboczy JSON i projekcja publiczna w jednym rekordzie, unikat `owner_id,creation_key`, powiązanie firmy i okładki, PLN jako całkowita liczba groszy. |
| Atrybuty | Wersjonowane definicje startowe i polityka JSON na kategorii. Znormalizowane wartości rekordu utrzymują typ przewidziany w definicji. |
| Moderacja | Unikat numeru rewizji w obrębie ogłoszenia. Zdarzenia zapisują przejście, aktora, powód i klucz idempotencji. |
| Publikacje | Rejestr zużycia kwoty limitu, rewizji i jednorazowego uprawnienia. Klucz uprawnienia publikacyjnego może wystąpić w historii tylko raz. |
| Katalog | Indeksy cyklu, widoczności, relacji i kolejności katalogowej oraz zachowany FULLTEXT tytułu/opisu. Wirtualna kolumna `catalog_active` odpowiada za dwa stany publiczne. |
| Tablice pomocnicze | Unikat ulubionego na parę konto–oferta, agregat na parę oferta–dzień, kolejka zgłoszeń i jednorazowy identyfikator właściciela podglądu importu. |

## ERD Etapu 06

Szósta migracja dodaje kolumny do istniejących kategorii i lokalizacji oraz tabele słowników, atrybutów, przekierowań, dokumentów wyszukiwania, filtrów, zapisów i raportów. Współrzędne referencyjne używają pary liczb dziesiętnych. Odczyty sprawdzają publiczną ofertę również po podłączeniu indeksu.

```mermaid
erDiagram
    CATEGORIES o|--o{ CATEGORIES : zawiera
    LOCATIONS o|--o{ LOCATIONS : grupuje
    CATEGORIES ||--o{ CATEGORY_CONNECTIONS : laczy
    CATEGORIES ||--o{ CATALOG_CATEGORY_ATTRIBUTES : przypisuje
    CATALOG_ATTRIBUTES ||--o{ CATALOG_CATEGORY_ATTRIBUTES : opisuje
    CATALOG_ATTRIBUTES ||--o{ CATALOG_ATTRIBUTE_VERSIONS : wersjonuje
    CATALOG_DICTIONARIES o|--o{ CATALOG_DICTIONARIES : zaleznosc
    CATALOG_DICTIONARIES ||--o{ CATALOG_DICTIONARY_ENTRIES : zawiera
    CATALOG_DICTIONARIES o|--o{ CATALOG_ATTRIBUTES : waliduje
    LISTINGS ||--o| LISTING_SEARCH_DOCUMENTS : indeksuje
    LISTINGS ||--o{ LISTING_SEARCH_VALUES : filtruje
    USERS ||--o{ SAVED_SEARCHES : zapisuje
```

`catalog_redirects` zachowuje adres i docelowy identyfikator powierzchni. `catalog_vocabulary` oraz `search_synonyms` wspierają dopasowanie prefiksów. `search_daily_metrics` zachowuje agregaty bez identyfikatorów odwiedzających. `catalog_settings` serializuje zmiany drzewa i wskazuje wersję indeksu. [Aktualizacja](UPGRADE_STAGE_05_TO_06.md)

## ERD Etapu 07

```mermaid
erDiagram
  listings ||--o{ message_threads : "kontekst"
  users ||--o{ message_members : "uczestnik"
  message_threads ||--|{ message_members : "członkostwo"
  message_threads ||--o{ messages : "historia"
  users ||--o{ messages : "nadawca"
  messages ||--o{ message_attachments : "wspólne zdjęcia"
  message_threads ||--o{ message_attachments : "własne szkice i zdjęcia"
  message_threads ||--o{ message_reports : "zakres dowodu"
  users ||--o{ message_reports : "reporter"
  users ||--o{ message_blocks : "właściciel blokady"
  users ||--o{ message_templates : "autor"
  users ||--o{ notification_preferences : "ustawienia"
  users ||--o{ notifications : "odbiorca"
  users ||--o{ notification_deliveries : "odbiorca SMTP"
  notification_deliveries |o--o{ notifications : "grupa dostawy"
  users ||--o{ portal_announcements : "administrator"
  listing_events ||--o| favorite_notice_batches : "kursory powiadomień"
```

| Obszar | Schemat i koszt operacji |
| --- | --- |
| `message_threads`, `message_members` | Unikalny zakres oferty i pary. Indeks członkostwa według konta, archiwizacji, aktywności, wątku. Uczestnik ma oddzielne pozycje i ustawienia. Powiązanie firmy jest opcjonalne. |
| `messages`, `message_attachments` | Unikalne `(thread_id,position)` i `(thread_id,sender_id,client_key)`. Indeksy autora i czasu, skrótu antyspamowego oraz FULLTEXT służą własnym rozmowom i kontrolom nadużyć. Załącznik ma klucz idempotencji, ścieżkę logiczną, rozmiar i opcjonalne przypisanie do wiadomości. |
| `message_blocks`, `message_reports`, `message_templates` | Blokada w parze, raport deduplikowany per zakres i powód, osobiste szablony. Raport utrwala granicę historii oraz decyzję i moderatora. |
| `notifications`, `notification_deliveries`, `notification_preferences` | Klucz użytkownika i zdarzenia jest unikalny. Odczyty skrzynki, terminy i stan wysyłki mają odrębne indeksy. Powiadomienia są grupowane pod identyfikatorem wysyłki. Preferencja ma klucz użytkownika i tematu. |
| `portal_announcements`, `favorite_notice_batches` | Kursory odbiorców i małe porcje aktywnych zadań. Odwrotny indeks `listing_favorites(listing_id,user_id)` obsługuje odbiorców istniejących zapisów. |
| `communication_settings`, `notification_templates` | Walidowana konfiguracja w jednym rekordzie i osobne szablony według typu zdarzenia. |

Migracja `2026_12_02_000007_create_communications` ma ten sam schemat i dane bazowe w Laravel i w pliku aktualizacyjnym. Aktualizacja dodaje 14 tabel oraz indeks powiadomień o ulubionych. Wypowiedzi i daty zdarzeń zachowują kolejność w bazie, a znaczniki czasu są przechowywane w UTC. [Aktualizacja](UPGRADE_STAGE_06_TO_07.md)

## ERD Etapu 08

```mermaid
erDiagram
  COMPANY_PROFILES o|--o| COMPANY_SITES : "dane rejestrowe Etapu 04"
  USERS ||--o{ COMPANY_SITES : "właściciel"
  COMPANY_SITES ||--o{ COMPANY_MEMBERS : "uprawnienia zespołu"
  COMPANY_SITES ||--o{ COMPANY_ENTRIES : "usługi, ceny, portfolio i oddziały"
  COMPANY_ENTRIES o|--o{ COMPANY_ASSETS : "warianty WebP"
  COMPANY_REVIEWS o|--o{ COMPANY_ASSETS : "zdjęcia opinii"
  COMPANY_SITES ||--o{ COMPANY_REVIEWS : "reputacja"
  COMPANY_REVIEWS ||--o{ COMPANY_REVIEW_HISTORY : "decyzje i zmiany"
  COMPANY_SITES ||--o{ COMPANY_CASES : "weryfikacja i własność"
  COMPANY_SITES ||--o{ COMPANY_GRANTS : "przydział pakietu"
  COMPANY_SITES ||--o{ COMPANY_REPLY_TEMPLATES : "szablony skrzynki firmowej"
  COMPANY_SITES ||--o{ COMPANY_DAILY_METRICS : "agregaty ruchu"
  COMPANY_SITES o|--o{ MESSAGE_THREADS : "zapytanie klienta"
  MESSAGE_THREADS ||--o{ COMPANY_NOTES : "notatki zespołu"
  MESSAGE_THREADS ||--o{ COMPANY_INQUIRIES : "dane zapytania"
```

Indeksy katalogu obejmują status, datę publikacji, lokalizację, reputację oraz współrzędne. Indeks FULLTEXT obejmuje nazwę i tekst wyszukiwania. Relacje pośrednie mają klucze zaczynające się od kategorii albo lokalizacji. Zdjęcia i wpisy zachowują dane oraz kolejność wersji opublikowanej. Historia uprawnień, weryfikacji, moderacji i zaproszeń pozostaje odrębna od publicznych treści.

Zmieniono klucze relacji `listings` i `message_threads` oraz dodano ślad operatora w `messages`. CHECK rozmowy wymaga dokładnie jednego kontekstu. Dane z poprzednich etapów używają istniejącego powiązania z ogłoszeniem. [Próba migracji](UPGRADE_STAGE_07_TO_08.md)

## Etap 09 · relacje zleceń

`09-service-requests-schema.sql` dodaje rekord zlecenia, prywatny kontakt, rewizje, zdjęcia, zdarzenia, formularze, dopasowania, oferty, wybory i dostęp do kontaktu. Tabele istniejących wiadomości i opinii otrzymują kontekst zlecenia oraz dodatkowe podstawy oceny. Wartość `request_context_key=0` zachowuje dotychczasowe rozróżnienie rozmów bez zlecenia.

```mermaid
erDiagram
    USERS ||--o{ SERVICE_REQUESTS : tworzy
    CATEGORIES ||--o{ SERVICE_REQUESTS : klasyfikuje
    LOCATIONS ||--o{ SERVICE_REQUESTS : lokalizuje
    SERVICE_REQUESTS ||--o| REQUEST_PRIVATE_DETAILS : chroni
    SERVICE_REQUESTS ||--o{ REQUEST_REVISIONS : wersjonuje
    SERVICE_REQUESTS ||--o{ REQUEST_IMAGES : ilustruje
    SERVICE_REQUESTS ||--o{ REQUEST_EVENTS : zapisuje
    SERVICE_REQUESTS ||--o{ REQUEST_MATCHES : dopasowuje
    COMPANY_SITES ||--o{ REQUEST_MATCHES : otrzymuje
    SERVICE_REQUESTS ||--o{ REQUEST_OFFERS : otrzymuje
    COMPANY_SITES ||--o{ REQUEST_OFFERS : składa
    REQUEST_OFFERS ||--o{ REQUEST_OFFER_VERSIONS : wersjonuje
    REQUEST_OFFER_VERSIONS ||--o{ REQUEST_AWARDS : utrwala
    SERVICE_REQUESTS ||--o{ REQUEST_REPORTS : dotyczy
    SERVICE_REQUESTS ||--o{ MESSAGE_THREADS : kontekst
    SERVICE_REQUESTS ||--o{ REQUEST_CONTACT_PERMISSIONS : zgoda
    SERVICE_REQUESTS ||--o{ LEAD_ACCESS : cel
    LEAD_GRANTS ||--o{ LEAD_ACCESS : przydział
    LEAD_ACCESS ||--o{ LEAD_LEDGER : historia
```

Dane kontrolne wydania obejmują 39 definicji formularzy, 6 produktów, cztery uprawnienia i ich przypisanie do istniejących ról. [Import i aktualizacja](UPGRADE_STAGE_08_TO_09.md)

## Etap 10 · relacje finansowe

```mermaid
erDiagram
    USERS ||--o{ FINANCE_ORDERS : kupuje
    COMPANY_SITES o|--o{ FINANCE_ORDERS : dotyczy
    FINANCE_PRODUCTS ||--o{ FINANCE_PRICES : wersjonuje
    FINANCE_TAX_RATES ||--o{ FINANCE_PRICES : określa
    FINANCE_PRICES ||--o{ FINANCE_ITEMS : utrwala
    FINANCE_ORDERS ||--|{ FINANCE_ITEMS : zawiera
    FINANCE_ORDERS ||--o| FINANCE_PAYMENTS : rozlicza
    FINANCE_PAYMENTS ||--o{ FINANCE_PAYMENT_EVENTS : otrzymuje
    FINANCE_PAYMENTS ||--o{ FINANCE_REFUNDS : zwraca
    FINANCE_ORDERS ||--o{ FINANCE_DOCUMENTS : dokumentuje
    FINANCE_DOCUMENTS ||--o| FINANCE_KSEF_JOBS : wysyła
    FINANCE_ITEMS ||--o| LISTING_PUBLICATION_GRANTS : przyznaje
    FINANCE_ITEMS ||--o| COMPANY_GRANTS : przyznaje
    FINANCE_ITEMS ||--o| LEAD_GRANTS : przyznaje
    FINANCE_ORDERS ||--o{ FINANCE_COUPON_USES : rezerwuje
    FINANCE_COUPONS ||--o{ FINANCE_COUPON_USES : ogranicza
```

Dodatkowe tabele przechowują konfigurację i wersje sprzedawcy, sekwencje numerów, szyfrowany profil zakupowy, reklamacje, uzgodnienia, zdarzenia i trwałą kolejkę. FK i unikalne klucze zabezpieczają dostawę, identyfikatory transakcji, limit kupującego oraz kojarzenie wpisów z dokumentami. Przejście z Etapu 09 dodaje opcjonalne powiązania w tabelach grantów, pozostawiając obowiązujące rekordy.

[Migracja](UPGRADE_STAGE_09_TO_10.md) · [Audyt](FINANCIAL_AUDIT.md)

## Etap 11 · monetyzacja

Tabele z prefiksem mon_ zapisują salda i użycia publikacji, promocje, metryki dzienne, preferencje, próby, polecenia i stany agregacji. Istniejące granty firmowe zapisują źródło, termin i migawkę warunków. Rejestry finansów wciąż przechowują dokumenty i wyniki rozliczeń. [Agregaty](FINANCIAL_AGGREGATES.md)

## Etap 12 · inwentarz i agregaty

Tabele ad_ obejmują konfigurację, formaty, powierzchnie, reklamodawców, kampanie, wersje kreacji, rezerwacje, rejestr zdarzeń i raporty. finance_prices otrzymało wymiary wyceny kampanii. Klucze raportów mon_finance_days i mon_finance_products obejmują generację, a mon_finance_work zapisuje ograniczone partie. Stare agregaty zachowują generację 1. [Schemat i ERD](ADVERTISING_ARCHITECTURE.md) [Migracja](UPGRADE_STAGE_11_TO_12.md)

## ERD fizyczny Etapu 14.1

Migracja `2026_12_14_000016_enable_guest_publications` dodaje alternatywną, sprawdzaną przez bazę relację właściciela do publikacji, cykli, grantów, zamówień i wybranych operacji. `guest_verified_at` rozróżnia zapisany szkic od publikacji potwierdzonej dla danego adresu. `guest_origin_id` utrwala pochodzenie zlecenia po przyłączeniu do konta. Wygasłe szkice są identyfikowane przez indeks pola wyliczanego `guest_pending_at`.

Aktywny HMAC adresu ma jeden rekord na instalację. Historia HMAC pozostaje dostępna dla ograniczeń po przypisaniu. Tokeny mają indeks skrótu, czasu ważności i zakresu. Rozmowy zapisują odrębny kontekst ogłoszenia lub zlecenia z firmą. Treść wpisu jest zaszyfrowana, a identyfikator wysłania unikalny w relacji do strony i wątku.

[ERD i zasady blokad](GUEST_PUBLICATION_ARCHITECTURE.md) · [Plan aktualizacji](UPGRADE_STAGE_14_TO_14_1.md)

## Etap 15 · redakcja

Wiersz treści zachowuje właściciela, redaktora, etap procesu i aktualny numer szkicu. Wersje są niezmienne. Projekcja ma ograniczenie unikalności sekcji i slug, indeksy list i pełnego tekstu. Publikacja aktualizuje projekcję, tagi i audyt w jednej transakcji.

~~~mermaid
erDiagram
  CMS_ENTRIES ||--o{ CMS_VERSIONS : wersje
  CMS_ENTRIES ||--o| CMS_PUBLICATIONS : projekcja
  CMS_VERSIONS ||--o| CMS_PUBLICATIONS : akceptacja
  CMS_VERSIONS ||--o{ CMS_VERSION_MEDIA : grafiki
  CMS_CATEGORIES ||--o{ CMS_PUBLICATIONS : taksonomia
  CMS_AUTHORS ||--o{ CMS_PUBLICATIONS : autor
  CMS_SOURCES ||--o{ CMS_TOPICS : tematy
  CMS_SUBSCRIBERS ||--o{ CMS_NEWSLETTER_DELIVERIES : odbiorca
  CMS_NEWSLETTERS ||--o{ CMS_NEWSLETTER_DELIVERIES : wydanie
  FINANCE_ITEMS ||--o| AD_SPONSORED_BRIEFS : świadczenie
~~~

[Architektura](CMS_ARCHITECTURE.md) · [Import](UPGRADE_STAGE_14_1_TO_15.md)
