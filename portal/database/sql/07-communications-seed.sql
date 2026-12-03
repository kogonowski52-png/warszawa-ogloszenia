INSERT IGNORE INTO communication_settings (id,settings) VALUES (1,JSON_OBJECT());

INSERT IGNORE INTO permissions (slug,name) VALUES
    ('messages.moderate','Moderacja zgłoszonej komunikacji'),
    ('communications.configure','Konfiguracja komunikacji i poczty'),
    ('communications.announce','Zarządzanie komunikatami portalu'),
    ('communications.monitor','Monitorowanie komunikacji');

INSERT IGNORE INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE p.slug IN ('messages.moderate','communications.configure','communications.announce','communications.monitor')
AND r.slug IN ('administrator','superadministrator');
