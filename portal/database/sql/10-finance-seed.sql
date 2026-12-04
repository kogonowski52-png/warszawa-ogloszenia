INSERT INTO finance_settings (id,options) VALUES
 (1,'{"operator":"p24","refund_second_gross":20000,"expiry_minutes":30,"prefixes":{"invoice":"FV","correction":"KOR","proforma":"PRO","order":"ZAM","receipt":"POT"}}');

INSERT INTO finance_products (public_id,sku,name,description,kind,state,delivery,period_days) VALUES
 ('01KG0KAK000000000000000001','publication','Publikacja ogłoszenia','Jedno uprawnienie do płatnej publikacji wybranego ogłoszenia.','publication','draft','{}',30),
 ('01KG0KAK000000000000000002','company-premium-30','Firma Premium · 30 dni','Czasowy dostęp do funkcji pakietu Premium dla wybranej firmy.','company','draft','{"tier":"premium"}',30),
 ('01KG0KAK000000000000000003','lead-answers-10','10 odpowiedzi na zlecenia','Pakiet kredytów do odpowiedzi na zlecenia dla wybranej firmy.','leads','draft','{"kind":"answer","units":10}',90),
 ('01KG0KAK000000000000000004','lead-contacts-10','10 dostępów do kontaktów','Pakiet kredytów na udostępniane kontakty w giełdzie zleceń.','leads','draft','{"kind":"contact","units":10}',90),
 ('01KG0KAK000000000000000005','renewal','Odnowienie ogłoszenia','Planowany produkt.','renewal','inactive','{}',NULL),
 ('01KG0KAK000000000000000006','highlight','Wyróżnienie ogłoszenia','Planowany produkt.','highlight','inactive','{}',NULL),
 ('01KG0KAK000000000000000007','bump','Podbicie ogłoszenia','Planowany produkt.','bump','inactive','{}',NULL),
 ('01KG0KAK000000000000000008','home-promotion','Promocja na stronie głównej','Planowany produkt.','home_promotion','inactive','{}',NULL),
 ('01KG0KAK000000000000000009','category-promotion','Promocja w kategorii','Planowany produkt.','category_promotion','inactive','{}',NULL),
 ('01KG0KAK000000000000000010','listing-package','Pakiet ogłoszeń','Planowany produkt.','listing_package','inactive','{}',NULL),
 ('01KG0KAK000000000000000011','subscription','Abonament','Planowany produkt.','subscription','inactive','{}',NULL),
 ('01KG0KAK000000000000000012','ad-campaign','Kampania reklamowa','Planowany produkt.','ad_campaign','inactive','{}',NULL),
 ('01KG0KAK000000000000000013','sponsored-article','Artykuł sponsorowany','Planowany produkt.','sponsored_article','inactive','{}',NULL),
 ('01KG0KAK000000000000000014','extra-feature','Funkcja dodatkowa','Planowany produkt.','extra','inactive','{}',NULL);

INSERT INTO permissions (slug,name) VALUES
 ('finance.orders','Odczyt zamówień'),('finance.payments','Odczyt płatności'),
 ('finance.documents','Odczyt dokumentów'),('finance.products','Zarządzanie produktami'),
 ('finance.prices','Zarządzanie cenami'),('finance.coupons','Zarządzanie kuponami'),
 ('finance.refund_request','Wnioskowanie o zwrot'),('finance.refund_approve','Zatwierdzanie zwrotu'),
 ('finance.reconcile','Uzgadnianie i reklamacje'),('finance.corrections','Uzupełnianie dokumentów rozliczeniowych'),
 ('finance.tax','Zarządzanie podatkami'),('finance.providers','Konfiguracja operatorów'),
 ('finance.ksef','Obsługa KSeF'),('finance.export','Eksport finansowy');
INSERT INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE p.slug LIKE 'finance.%' AND r.slug IN ('administrator','superadministrator');
