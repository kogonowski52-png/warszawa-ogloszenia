INSERT INTO adsense_settings (id) VALUES (1);

INSERT INTO adsense_placements (placement_id)
SELECT id FROM ad_placements WHERE surface <> 'cms';

INSERT INTO adsense_routes (route) VALUES
('home'),('categories'),('search'),('listing'),('catalog.category'),('catalog.location'),('catalog.combination'),
('companies.index'),('companies.category'),('companies.location'),('companies.show'),('jobs.index'),('jobs.landing'),('jobs.show');

INSERT INTO permissions (slug,name) VALUES
('adsense.configure','Konfiguracja AdSense i CMP'),
('adsense.moderate','Kwalifikacja treści do AdSense'),
('adsense.reports','Zewnętrzne raporty AdSense');

INSERT IGNORE INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE r.slug = 'administrator' AND p.slug IN ('adsense.configure','adsense.moderate','adsense.reports');
