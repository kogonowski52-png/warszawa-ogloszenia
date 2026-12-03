INSERT INTO company_settings (id,options) VALUES (1,JSON_OBJECT('image_kib',2048,'quota_mb',256,'case_days',180,'invite_per_day',6));
INSERT INTO company_tiers (code,label,monthly_grosze,rules) VALUES
 ('free','Podstawowy',0,JSON_OBJECT('portfolio',5,'members',0,'services',6,'prices',12,'branches',1,'gallery',4,'extended',false,'analytics',false,'hide_ads',false)),
 ('premium','Premium',4900,JSON_OBJECT('portfolio',30,'members',0,'services',16,'prices',32,'branches',2,'gallery',12,'extended',true,'analytics',true,'hide_ads',true)),
 ('business','Business',9900,JSON_OBJECT('portfolio',100,'members',5,'services',40,'prices',80,'branches',8,'gallery',24,'extended',true,'analytics',true,'hide_ads',true)),
 ('pro','Pro',19900,JSON_OBJECT('portfolio',250,'members',15,'services',80,'prices',160,'branches',25,'gallery',40,'extended',true,'analytics',true,'hide_ads',true));

INSERT INTO permissions (slug,name) VALUES
 ('companies.moderate','Moderacja przedsiębiorstw i opinii'),
 ('companies.verify','Weryfikacja firm i własności'),
 ('companies.manage','Ustawienia katalogu i raporty'),
 ('companies.grants','Nadawanie pakietów firmowych');
INSERT INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE p.slug IN ('companies.moderate','companies.verify','companies.manage','companies.grants')
  AND (r.slug IN ('administrator','superadministrator') OR (r.slug='moderator' AND p.slug='companies.moderate'));
