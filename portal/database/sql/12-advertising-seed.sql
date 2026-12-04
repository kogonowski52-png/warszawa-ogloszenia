INSERT INTO ad_settings (id,terms_version) VALUES (1,'test-2026-12');

INSERT INTO ad_rollup_state (id) VALUES (1);

INSERT INTO ad_formats (code,label,width,height,max_bytes) VALUES
('billboard','Billboard 970 × 250',970,250,180000),
('leaderboard','Leaderboard 728 × 90',728,90,120000),
('rectangle','Rectangle 300 × 250',300,250,120000),
('large-rectangle','Large Rectangle 336 × 280',336,280,140000),
('half-page','Half Page 300 × 600',300,600,190000),
('mobile','Baner mobilny 320 × 100',320,100,90000),
('native','Reklama natywna',600,400,130000),
('responsive','Baner elastyczny',970,320,180000);

INSERT INTO ad_placements (code,label,surface,formats,devices,capacity,enabled,bookable) VALUES
('home','Strona główna · pod nowymi ogłoszeniami','home','["billboard","leaderboard","mobile","responsive"]','["desktop","tablet","mobile"]',4,1,1),
('home-between','Strona główna · między sekcjami','home','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',4,1,1),
('home-local','Strona główna · usługi w dzielnicach','home','["native","responsive"]','["desktop","tablet","mobile"]',3,1,1),
('home-side','Strona główna · kolumna boczna','home','["rectangle","half-page"]','["desktop"]',3,1,1),
('home-mobile','Strona główna · mobilne','home','["mobile","native"]','["mobile"]',3,1,1),
('listing-search-top','Wyniki ogłoszeń · nad listą','search','["leaderboard","responsive","mobile"]','["desktop","tablet","mobile"]',4,1,1),
('listing-search','Wyniki ogłoszeń · w treści','search','["leaderboard","mobile","responsive"]','["desktop","tablet","mobile"]',4,1,1),
('listing-search-side','Wyniki ogłoszeń · kolumna boczna','search','["rectangle","large-rectangle","half-page"]','["desktop"]',3,1,1),
('listing-search-native','Wyniki ogłoszeń · karta reklamowa','search','["native"]','["desktop","tablet","mobile"]',4,1,1),
('listing-detail','Szczegóły ogłoszenia','listing','["rectangle","large-rectangle","native","mobile"]','["desktop","tablet","mobile"]',3,1,1),
('listing-categories','Indeks kategorii','categories','["responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('catalog-category','Strona kategorii','landing','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('catalog-location','Strona lokalizacji','landing','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('directory-inline','Katalog firm','directory','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('company-profile-inline','Wizytówka firmy','company','["rectangle","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('jobs-home-inline','Giełda zleceń','jobs','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('jobs-results-inline','Wyniki zleceń','jobs','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('jobs-category-inline','Kategoria zleceń','jobs','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('jobs-location-inline','Lokalizacja zleceń','jobs','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('jobs-detail-inline','Szczegóły publicznego zlecenia','job','["responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('listing-search-row','Wyniki ogłoszeń · między wierszami','search','["leaderboard","mobile","responsive"]','["desktop","tablet","mobile"]',3,1,1),
('catalog-category-top','Kategoria · miejsce pod nagłówkiem','landing','["billboard","leaderboard","responsive","mobile"]','["desktop","tablet","mobile"]',3,1,1),
('catalog-category-side','Kategoria · kolumna boczna','landing','["rectangle","large-rectangle","half-page"]','["desktop"]',3,1,1),
('listing-detail-side','Szczegóły ogłoszenia · kolumna boczna','listing','["rectangle","half-page"]','["desktop"]',3,1,1),
('listing-detail-bottom','Szczegóły ogłoszenia · pod treścią','listing','["leaderboard","responsive","mobile","native"]','["desktop","tablet","mobile"]',3,1,1),
('cms-guide-inline','CMS · poradnik','cms','["responsive","mobile","native"]','["desktop","tablet","mobile"]',3,0,0),
('cms-topic-inline','CMS · strona tematyczna','cms','["responsive","mobile","native"]','["desktop","tablet","mobile"]',3,0,0),
('cms-article-inline','CMS · treść artykułu','cms','["responsive","mobile","native"]','["desktop","tablet","mobile"]',3,0,0),
('cms-article-side','CMS · kolumna boczna','cms','["rectangle","half-page"]','["desktop"]',3,0,0);

INSERT INTO permissions (slug,name) VALUES
('advertising.inventory','Zarządzanie powierzchniami i formatami'),
('advertising.prices','Ceny reklam i dostępność sprzedaży'),
('advertising.moderate','Moderacja i kampanie własne'),
('advertising.reports','Raporty reklamowe');

INSERT INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE p.slug LIKE 'advertising.%' AND (r.slug IN ('administrator','superadministrator')
    OR (r.slug='moderator' AND p.slug='advertising.moderate')
    OR (r.slug='ksiegowosc' AND p.slug='advertising.reports'));

INSERT INTO finance_products (public_id,sku,name,description,kind,state,delivery,period_days) VALUES
('01KBDV6ADART1C1ETEST000012','ad-sponsored-article','Artykuł sponsorowany','Przygotowanie publikacji redakcyjnej po uruchomieniu integracji CMS.','ad_campaign','draft','{"model":"sponsored_article"}',30);
