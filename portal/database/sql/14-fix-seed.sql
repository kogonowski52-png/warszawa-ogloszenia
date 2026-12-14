INSERT IGNORE INTO permissions (slug,name) VALUES
    ('support.manage','Obsługa zgłoszeń pomocy'),
    ('users.registration-risk','Weryfikacja podejrzanych rejestracji'),
    ('listings.control','Zarządzanie widocznością i kategorią ogłoszeń');

INSERT IGNORE INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE (r.slug IN ('administrator','superadministrator') AND p.slug IN ('support.manage','users.registration-risk','listings.control'))
   OR (r.slug='obsluga-klienta' AND p.slug='support.manage')
   OR (r.slug='moderator' AND p.slug IN ('listings.control','admin.audit'));
