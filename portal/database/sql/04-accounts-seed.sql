INSERT IGNORE INTO roles (slug, name) VALUES
    ('prywatny','Użytkownik prywatny'),
    ('firma','Użytkownik firmowy'),
    ('reklamodawca','Reklamodawca'),
    ('moderator','Moderator'),
    ('redaktor','Redaktor'),
    ('obsluga-klienta','Obsługa klienta'),
    ('ksiegowosc','Księgowość'),
    ('administrator','Administrator portalu'),
    ('superadministrator','Superadministrator');

INSERT IGNORE INTO permissions (slug, name) VALUES
    ('portal-admin','Dostęp do panelu systemowego'),
    ('users.read','Przeglądanie kont'),
    ('users.private','Odczyt kontaktu użytkownika'),
    ('users.status','Zmiana statusu konta'),
    ('users.sessions','Unieważnianie sesji konta'),
    ('users.roles','Zmiana ról konta'),
    ('users.permissions','Zmiana indywidualnych uprawnień'),
    ('admin.audit','Odczyt audytu systemowego'),
    ('admin.queue','Odczyt stanu kolejki'),
    ('admin.settings','Odczyt ustawień technicznych');

INSERT IGNORE INTO permission_role (permission_id, role_id)
SELECT p.id, r.id FROM permissions p CROSS JOIN roles r
WHERE (r.slug IN ('administrator','superadministrator') AND p.slug IN
    ('portal-admin','users.read','users.private','users.status','users.sessions','users.roles','users.permissions','admin.audit','admin.queue','admin.settings'))
   OR (r.slug = 'obsluga-klienta' AND p.slug IN ('portal-admin','users.read'))
   OR (r.slug IN ('moderator','redaktor','ksiegowosc') AND p.slug = 'portal-admin');

INSERT IGNORE INTO role_user (role_id, user_id)
SELECT roles.id, users.id FROM users JOIN roles ON roles.slug = 'prywatny';

INSERT IGNORE INTO identity_installations (id) VALUES (1);
