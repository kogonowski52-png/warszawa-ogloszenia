INSERT IGNORE INTO roles (slug,name) VALUES
    ('administrator-techniczny','Administrator techniczny'),
    ('operator-reklam','Operator reklam'),
    ('administrator-prywatnosci','Administrator prywatności'),
    ('analityk','Analityk portalu'),
    ('specjalista-seo','Specjalista SEO');

INSERT IGNORE INTO permissions (slug,name) VALUES
    ('portal.appearance','Zarządzanie wyglądem portalu'),
    ('portal.media','Zarządzanie grafikami portalu'),
    ('admin.maintenance','Zarządzanie trybem konserwacji'),
    ('admin.backups','Rejestr kopii zapasowych'),
    ('admin.audit.export','Eksport dziennika administracyjnego'),
    ('admin.queue.retry','Ponowienie bezpiecznego zadania kolejki'),
    ('admin.metrics','Odczyt zagregowanych wskaźników portalu');

INSERT IGNORE INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE (r.slug='superadministrator' AND p.slug IN ('portal.appearance','portal.media','admin.maintenance','admin.backups','admin.audit.export','admin.queue.retry','adsense.configure','adsense.moderate','adsense.reports'))
    OR (r.slug='administrator' AND p.slug IN ('portal.appearance','portal.media','admin.backups','admin.audit.export'))
    OR (r.slug='redaktor' AND p.slug IN ('portal.appearance','portal.media'))
    OR (r.slug='administrator-techniczny' AND p.slug IN ('portal-admin','admin.audit','admin.queue','admin.settings','admin.maintenance','admin.backups','admin.queue.retry'))
    OR (r.slug='operator-reklam' AND p.slug IN ('portal-admin','advertising.inventory','advertising.moderate','advertising.reports','adsense.reports','adsense.moderate'))
    OR (r.slug='administrator-prywatnosci' AND p.slug IN ('portal-admin','users.read','admin.audit'))
    OR (r.slug='analityk' AND p.slug IN ('portal-admin','admin.metrics'))
    OR (r.slug='specjalista-seo' AND p.slug IN ('portal-admin','search.reports'));

INSERT IGNORE INTO permission_user (permission_id,user_id)
SELECT next_permission.id, previous.user_id FROM permission_user previous
    JOIN permissions old_permission ON old_permission.id=previous.permission_id AND old_permission.slug='admin.settings'
    JOIN permissions next_permission ON next_permission.slug='portal.appearance';
