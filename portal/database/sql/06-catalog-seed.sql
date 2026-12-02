INSERT IGNORE INTO catalog_settings (id,radii) VALUES (1,JSON_ARRAY(5,10,15,25,50,75,100));

INSERT IGNORE INTO permissions (slug,name) VALUES
        ('catalog.categories','Zarządzanie drzewem kategorii'),
        ('catalog.attributes','Zarządzanie atrybutami i słownikami'),
        ('catalog.locations','Zarządzanie lokalizacjami'),
        ('search.reports','Raporty i konfiguracja wyszukiwarki');

INSERT IGNORE INTO permission_role (permission_id,role_id)
        SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
        WHERE r.slug IN ('administrator','superadministrator')
          AND p.slug IN ('catalog.categories','catalog.attributes','catalog.locations','search.reports');

UPDATE categories SET reference_key=_utf8mb4 X'75736c756769', sort_order=10, icon=_utf8mb4 X'626f6c74', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'75736c756769' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c756769',_utf8mb4 X'75736c756769',_utf8mb4 X'5573c582756769',NULL,10,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c756769',_utf8mb4 X'5573c582756769' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c756769' AND slug=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79',_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79',_utf8mb4 X'496e7374616c61636a6520692073657277697320746563686e69637a6e79',parent.id,20,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e7374616c61636a6520692073657277697320746563686e69637a6e79',_utf8mb4 X'496e7374616c61636a6520692073657277697320746563686e69637a6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79' AND slug=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'656c656b7472796379',_utf8mb4 X'656c656b7472796379',_utf8mb4 X'456c656b7472796379',parent.id,30,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'656c656b7472796379',_utf8mb4 X'456c656b7472796379' FROM categories
        WHERE reference_key=_utf8mb4 X'656c656b7472796379' AND slug=_utf8mb4 X'656c656b7472796379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6879647261756c696379',_utf8mb4 X'6879647261756c696379',_utf8mb4 X'4879647261756c696379',parent.id,40,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6879647261756c696379',_utf8mb4 X'4879647261756c696379' FROM categories
        WHERE reference_key=_utf8mb4 X'6879647261756c696379' AND slug=_utf8mb4 X'6879647261756c696379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6c696d6174797a61636a61',_utf8mb4 X'6b6c696d6174797a61636a61',_utf8mb4 X'4b6c696d6174797a61636a61',parent.id,50,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6c696d6174797a61636a61',_utf8mb4 X'4b6c696d6174797a61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6c696d6174797a61636a61' AND slug=_utf8mb4 X'6b6c696d6174797a61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77656e74796c61636a61',_utf8mb4 X'77656e74796c61636a61',_utf8mb4 X'57656e74796c61636a61',parent.id,60,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77656e74796c61636a61',_utf8mb4 X'57656e74796c61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'77656e74796c61636a61' AND slug=_utf8mb4 X'77656e74796c61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e7374616c61636a652d67727a6577637a65',_utf8mb4 X'696e7374616c61636a652d67727a6577637a65',_utf8mb4 X'496e7374616c61636a652067727a6577637a65',parent.id,70,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e7374616c61636a652067727a6577637a65',_utf8mb4 X'496e7374616c61636a652067727a6577637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'696e7374616c61636a652d67727a6577637a65' AND slug=_utf8mb4 X'696e7374616c61636a652d67727a6577637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'666f746f776f6c7461696b61',_utf8mb4 X'666f746f776f6c7461696b61',_utf8mb4 X'466f746f776f6c7461696b61',parent.id,80,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'666f746f776f6c7461696b61',_utf8mb4 X'466f746f776f6c7461696b61' FROM categories
        WHERE reference_key=_utf8mb4 X'666f746f776f6c7461696b61' AND slug=_utf8mb4 X'666f746f776f6c7461696b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6170726177612d616764',_utf8mb4 X'6e6170726177612d616764',_utf8mb4 X'4e61707261776120414744',parent.id,90,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61707261776120616764',_utf8mb4 X'4e61707261776120414744' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6170726177612d616764' AND slug=_utf8mb4 X'6e6170726177612d616764';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d736c75736172736b6965',_utf8mb4 X'75736c7567692d736c75736172736b6965',_utf8mb4 X'5573c58275676920c59b6c75736172736b6965',parent.id,100,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'696e7374616c61636a652d692d7365727769732d746563686e69637a6e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c75676920736c75736172736b6965',_utf8mb4 X'5573c58275676920c59b6c75736172736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d736c75736172736b6965' AND slug=_utf8mb4 X'75736c7567692d736c75736172736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965',_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965',_utf8mb4 X'4275646f776120692077796b6fc584637a656e6965',parent.id,110,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6275646f776120692077796b6f6e637a656e6965',_utf8mb4 X'4275646f776120692077796b6fc584637a656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965' AND slug=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d72656d6f6e746f7765',_utf8mb4 X'75736c7567692d72656d6f6e746f7765',_utf8mb4 X'5573c5827567692072656d6f6e746f7765',parent.id,120,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c7567692072656d6f6e746f7765',_utf8mb4 X'5573c5827567692072656d6f6e746f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d72656d6f6e746f7765' AND slug=_utf8mb4 X'75736c7567692d72656d6f6e746f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796b6f6e637a656e69612d776e6574727a',_utf8mb4 X'77796b6f6e637a656e69612d776e6574727a',_utf8mb4 X'57796b6fc584637a656e696120776ec49974727a',parent.id,130,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796b6f6e637a656e696120776e6574727a',_utf8mb4 X'57796b6fc584637a656e696120776ec49974727a' FROM categories
        WHERE reference_key=_utf8mb4 X'77796b6f6e637a656e69612d776e6574727a' AND slug=_utf8mb4 X'77796b6f6e637a656e69612d776e6574727a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616c6f77616e69652d736369616e',_utf8mb4 X'6d616c6f77616e69652d736369616e',_utf8mb4 X'4d616c6f77616e696520c59b6369616e',parent.id,140,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616c6f77616e696520736369616e',_utf8mb4 X'4d616c6f77616e696520c59b6369616e' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616c6f77616e69652d736369616e' AND slug=_utf8mb4 X'6d616c6f77616e69652d736369616e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'676c617a75726e696379',_utf8mb4 X'676c617a75726e696379',_utf8mb4 X'476c617a75726e696379',parent.id,150,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'676c617a75726e696379',_utf8mb4 X'476c617a75726e696379' FROM categories
        WHERE reference_key=_utf8mb4 X'676c617a75726e696379' AND slug=_utf8mb4 X'676c617a75726e696379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'63796b6c696e6f77616e6965',_utf8mb4 X'63796b6c696e6f77616e6965',_utf8mb4 X'43796b6c696e6f77616e6965',parent.id,160,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'63796b6c696e6f77616e6965',_utf8mb4 X'43796b6c696e6f77616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'63796b6c696e6f77616e6965' AND slug=_utf8mb4 X'63796b6c696e6f77616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f6e74617a2d64727a7769',_utf8mb4 X'6d6f6e74617a2d64727a7769',_utf8mb4 X'4d6f6e7461c5bc2064727a7769',parent.id,170,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f6e74617a2064727a7769',_utf8mb4 X'4d6f6e7461c5bc2064727a7769' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f6e74617a2d64727a7769' AND slug=_utf8mb4 X'6d6f6e74617a2d64727a7769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f6e74617a2d6f67726f647a656e',_utf8mb4 X'6d6f6e74617a2d6f67726f647a656e',_utf8mb4 X'4d6f6e7461c5bc206f67726f647a65c584',parent.id,180,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f6e74617a206f67726f647a656e',_utf8mb4 X'4d6f6e7461c5bc206f67726f647a65c584' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f6e74617a2d6f67726f647a656e' AND slug=_utf8mb4 X'6d6f6e74617a2d6f67726f647a656e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6272616d792d692d6175746f6d6174796b61',_utf8mb4 X'6272616d792d692d6175746f6d6174796b61',_utf8mb4 X'4272616d792069206175746f6d6174796b61',parent.id,190,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f77612d692d77796b6f6e637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6272616d792069206175746f6d6174796b61',_utf8mb4 X'4272616d792069206175746f6d6174796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6272616d792d692d6175746f6d6174796b61' AND slug=_utf8mb4 X'6272616d792d692d6175746f6d6174796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d2d692d6f746f637a656e6965',_utf8mb4 X'646f6d2d692d6f746f637a656e6965',_utf8mb4 X'446f6d2069206f746f637a656e6965',parent.id,200,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d2069206f746f637a656e6965',_utf8mb4 X'446f6d2069206f746f637a656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965' AND slug=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a6174616e69652d6d6965737a6b616e',_utf8mb4 X'7370727a6174616e69652d6d6965737a6b616e',_utf8mb4 X'5370727ac48574616e6965206d6965737a6b61c584',parent.id,210,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6174616e6965206d6965737a6b616e',_utf8mb4 X'5370727ac48574616e6965206d6965737a6b61c584' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a6174616e69652d6d6965737a6b616e' AND slug=_utf8mb4 X'7370727a6174616e69652d6d6965737a6b616e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a79737a637a656e69652d746170696365726b69',_utf8mb4 X'637a79737a637a656e69652d746170696365726b69',_utf8mb4 X'437a79737a637a656e696520746170696365726b69',parent.id,220,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a79737a637a656e696520746170696365726b69',_utf8mb4 X'437a79737a637a656e696520746170696365726b69' FROM categories
        WHERE reference_key=_utf8mb4 X'637a79737a637a656e69652d746170696365726b69' AND slug=_utf8mb4 X'637a79737a637a656e69652d746170696365726b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d796369652d6f6b69656e',_utf8mb4 X'6d796369652d6f6b69656e',_utf8mb4 X'4d79636965206f6b69656e',parent.id,230,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d79636965206f6b69656e',_utf8mb4 X'4d79636965206f6b69656e' FROM categories
        WHERE reference_key=_utf8mb4 X'6d796369652d6f6b69656e' AND slug=_utf8mb4 X'6d796369652d6f6b69656e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f67726f646e696374776f',_utf8mb4 X'6f67726f646e696374776f',_utf8mb4 X'4f67726f646e696374776f',parent.id,240,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f67726f646e696374776f',_utf8mb4 X'4f67726f646e696374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'6f67726f646e696374776f' AND slug=_utf8mb4 X'6f67726f646e696374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7069656c65676e61636a612d64727a6577',_utf8mb4 X'7069656c65676e61636a612d64727a6577',_utf8mb4 X'5069656cc499676e61636a612064727a6577',parent.id,250,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7069656c65676e61636a612064727a6577',_utf8mb4 X'5069656cc499676e61636a612064727a6577' FROM categories
        WHERE reference_key=_utf8mb4 X'7069656c65676e61636a612d64727a6577' AND slug=_utf8mb4 X'7069656c65676e61636a612d64727a6577';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64657a796e73656b636a61',_utf8mb4 X'64657a796e73656b636a61',_utf8mb4 X'44657a796e73656b636a61',parent.id,260,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64657a796e73656b636a61',_utf8mb4 X'44657a796e73656b636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'64657a796e73656b636a61' AND slug=_utf8mb4 X'64657a796e73656b636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f64736e69657a616e6965',_utf8mb4 X'6f64736e69657a616e6965',_utf8mb4 X'4f64c59b6e6965c5bc616e6965',parent.id,270,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f64736e69657a616e6965',_utf8mb4 X'4f64c59b6e6965c5bc616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6f64736e69657a616e6965' AND slug=_utf8mb4 X'6f64736e69657a616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62736c7567612d6669726d2d692d6974',_utf8mb4 X'6f62736c7567612d6669726d2d692d6974',_utf8mb4 X'4f6273c582756761206669726d2069204954',parent.id,280,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f62736c756761206669726d2069206974',_utf8mb4 X'4f6273c582756761206669726d2069204954' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974' AND slug=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7365727769732d6b6f6d70757465726f7779',_utf8mb4 X'7365727769732d6b6f6d70757465726f7779',_utf8mb4 X'536572776973206b6f6d70757465726f7779',parent.id,290,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736572776973206b6f6d70757465726f7779',_utf8mb4 X'536572776973206b6f6d70757465726f7779' FROM categories
        WHERE reference_key=_utf8mb4 X'7365727769732d6b6f6d70757465726f7779' AND slug=_utf8mb4 X'7365727769732d6b6f6d70757465726f7779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d696e666f726d617479637a6e65',_utf8mb4 X'75736c7567692d696e666f726d617479637a6e65',_utf8mb4 X'5573c58275676920696e666f726d617479637a6e65',parent.id,300,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c75676920696e666f726d617479637a6e65',_utf8mb4 X'5573c58275676920696e666f726d617479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d696e666f726d617479637a6e65' AND slug=_utf8mb4 X'75736c7567692d696e666f726d617479637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726f6a656b746f77616e69652d7374726f6e2d696e7465726e65746f77796368',_utf8mb4 X'70726f6a656b746f77616e69652d7374726f6e2d696e7465726e65746f77796368',_utf8mb4 X'50726f6a656b746f77616e6965207374726f6e20696e7465726e65746f77796368',parent.id,310,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726f6a656b746f77616e6965207374726f6e20696e7465726e65746f77796368',_utf8mb4 X'50726f6a656b746f77616e6965207374726f6e20696e7465726e65746f77796368' FROM categories
        WHERE reference_key=_utf8mb4 X'70726f6a656b746f77616e69652d7374726f6e2d696e7465726e65746f77796368' AND slug=_utf8mb4 X'70726f6a656b746f77616e69652d7374726f6e2d696e7465726e65746f77796368';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d6d61726b6574696e676f7765',_utf8mb4 X'75736c7567692d6d61726b6574696e676f7765',_utf8mb4 X'5573c582756769206d61726b6574696e676f7765',parent.id,320,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c756769206d61726b6574696e676f7765',_utf8mb4 X'5573c582756769206d61726b6574696e676f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d6d61726b6574696e676f7765' AND slug=_utf8mb4 X'75736c7567692d6d61726b6574696e676f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b736965676f776f7363',_utf8mb4 X'6b736965676f776f7363',_utf8mb4 X'4b7369c499676f776fc59bc487',parent.id,330,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b736965676f776f7363',_utf8mb4 X'4b7369c499676f776fc59bc487' FROM categories
        WHERE reference_key=_utf8mb4 X'6b736965676f776f7363' AND slug=_utf8mb4 X'6b736965676f776f7363';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d707261776e65',_utf8mb4 X'75736c7567692d707261776e65',_utf8mb4 X'5573c58275676920707261776e65',parent.id,340,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c75676920707261776e65',_utf8mb4 X'5573c58275676920707261776e65' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d707261776e65' AND slug=_utf8mb4 X'75736c7567692d707261776e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'746c756d61637a656e6961',_utf8mb4 X'746c756d61637a656e6961',_utf8mb4 X'54c582756d61637a656e6961',parent.id,350,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62736c7567612d6669726d2d692d6974';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'746c756d61637a656e6961',_utf8mb4 X'54c582756d61637a656e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'746c756d61637a656e6961' AND slug=_utf8mb4 X'746c756d61637a656e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f72742d692d77796e616a656d',_utf8mb4 X'7472616e73706f72742d692d77796e616a656d',_utf8mb4 X'5472616e73706f727420692077796e616a656d',parent.id,360,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f727420692077796e616a656d',_utf8mb4 X'5472616e73706f727420692077796e616a656d' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d' AND slug=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a6570726f7761647a6b69',_utf8mb4 X'70727a6570726f7761647a6b69',_utf8mb4 X'50727a6570726f7761647a6b69',parent.id,370,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a6570726f7761647a6b69',_utf8mb4 X'50727a6570726f7761647a6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a6570726f7761647a6b69' AND slug=_utf8mb4 X'70727a6570726f7761647a6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f72742d6c6f6b616c6e79',_utf8mb4 X'7472616e73706f72742d6c6f6b616c6e79',_utf8mb4 X'5472616e73706f7274206c6f6b616c6e79',parent.id,380,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f7274206c6f6b616c6e79',_utf8mb4 X'5472616e73706f7274206c6f6b616c6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f72742d6c6f6b616c6e79' AND slug=_utf8mb4 X'7472616e73706f72742d6c6f6b616c6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a65776f7a2d6d65626c69',_utf8mb4 X'70727a65776f7a2d6d65626c69',_utf8mb4 X'50727a6577c3b37a206d65626c69',parent.id,390,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a65776f7a206d65626c69',_utf8mb4 X'50727a6577c3b37a206d65626c69' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a65776f7a2d6d65626c69' AND slug=_utf8mb4 X'70727a65776f7a2d6d65626c69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f72742d70616c6574',_utf8mb4 X'7472616e73706f72742d70616c6574',_utf8mb4 X'5472616e73706f72742070616c6574',parent.id,400,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f72742070616c6574',_utf8mb4 X'5472616e73706f72742070616c6574' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f72742d70616c6574' AND slug=_utf8mb4 X'7472616e73706f72742d70616c6574';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796e616a656d2d7370727a657475',_utf8mb4 X'77796e616a656d2d7370727a657475',_utf8mb4 X'57796e616a656d207370727ac4997475',parent.id,410,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796e616a656d207370727a657475',_utf8mb4 X'57796e616a656d207370727ac4997475' FROM categories
        WHERE reference_key=_utf8mb4 X'77796e616a656d2d7370727a657475' AND slug=_utf8mb4 X'77796e616a656d2d7370727a657475';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6d6f632d64726f676f7761',_utf8mb4 X'706f6d6f632d64726f676f7761',_utf8mb4 X'506f6d6f632064726f676f7761',parent.id,420,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6d6f632064726f676f7761',_utf8mb4 X'506f6d6f632064726f676f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6d6f632d64726f676f7761' AND slug=_utf8mb4 X'706f6d6f632d64726f676f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369',_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369',_utf8mb4 X'4f7069656b6120692075726f637a7973746fc59b6369',parent.id,430,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b6120692075726f637a7973746f736369',_utf8mb4 X'4f7069656b6120692075726f637a7973746fc59b6369' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369' AND slug=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d6e61642d647a6965636d69',_utf8mb4 X'6f7069656b612d6e61642d647a6965636d69',_utf8mb4 X'4f7069656b61206e616420647a6965c4876d69',parent.id,440,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b61206e616420647a6965636d69',_utf8mb4 X'4f7069656b61206e616420647a6965c4876d69' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d6e61642d647a6965636d69' AND slug=_utf8mb4 X'6f7069656b612d6e61642d647a6965636d69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d6e61642d6f736f62616d692d73746172737a796d69',_utf8mb4 X'6f7069656b612d6e61642d6f736f62616d692d73746172737a796d69',_utf8mb4 X'4f7069656b61206e6164206f736f62616d692073746172737a796d69',parent.id,450,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b61206e6164206f736f62616d692073746172737a796d69',_utf8mb4 X'4f7069656b61206e6164206f736f62616d692073746172737a796d69' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d6e61642d6f736f62616d692d73746172737a796d69' AND slug=_utf8mb4 X'6f7069656b612d6e61642d6f736f62616d692d73746172737a796d69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'666f746f677261666961',_utf8mb4 X'666f746f677261666961',_utf8mb4 X'466f746f677261666961',parent.id,460,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'666f746f677261666961',_utf8mb4 X'466f746f677261666961' FROM categories
        WHERE reference_key=_utf8mb4 X'666f746f677261666961' AND slug=_utf8mb4 X'666f746f677261666961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66696c6d6f77616e6965',_utf8mb4 X'66696c6d6f77616e6965',_utf8mb4 X'46696c6d6f77616e6965',parent.id,470,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66696c6d6f77616e6965',_utf8mb4 X'46696c6d6f77616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'66696c6d6f77616e6965' AND slug=_utf8mb4 X'66696c6d6f77616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d6b7261776965636b6965',_utf8mb4 X'75736c7567692d6b7261776965636b6965',_utf8mb4 X'5573c582756769206b7261776965636b6965',parent.id,480,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c756769206b7261776965636b6965',_utf8mb4 X'5573c582756769206b7261776965636b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d6b7261776965636b6965' AND slug=_utf8mb4 X'75736c7567692d6b7261776965636b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7267616e697a61636a612d696d7072657a',_utf8mb4 X'6f7267616e697a61636a612d696d7072657a',_utf8mb4 X'4f7267616e697a61636a6120696d7072657a',parent.id,490,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7267616e697a61636a6120696d7072657a',_utf8mb4 X'4f7267616e697a61636a6120696d7072657a' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7267616e697a61636a612d696d7072657a' AND slug=_utf8mb4 X'6f7267616e697a61636a612d696d7072657a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6361746572696e67',_utf8mb4 X'6361746572696e67',_utf8mb4 X'4361746572696e67',parent.id,500,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6361746572696e67',_utf8mb4 X'4361746572696e67' FROM categories
        WHERE reference_key=_utf8mb4 X'6361746572696e67' AND slug=_utf8mb4 X'6361746572696e67';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f7a6f7374616c652d75736c756769',_utf8mb4 X'706f7a6f7374616c652d75736c756769',_utf8mb4 X'506f7a6f737461c58265207573c582756769',parent.id,510,_utf8mb4 X'626f6c74',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f7a6f7374616c652075736c756769',_utf8mb4 X'506f7a6f737461c58265207573c582756769' FROM categories
        WHERE reference_key=_utf8mb4 X'706f7a6f7374616c652d75736c756769' AND slug=_utf8mb4 X'706f7a6f7374616c652d75736c756769';

UPDATE categories SET reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479', sort_order=520, icon=_utf8mb4 X'746f6f6c', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479',_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479',_utf8mb4 X'4275646f776e696374776f20692072656d6f6e7479',NULL,520,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6275646f776e696374776f20692072656d6f6e7479',_utf8mb4 X'4275646f776e696374776f20692072656d6f6e7479' FROM categories
        WHERE reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479' AND slug=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6174657269616c792d6275646f776c616e65',_utf8mb4 X'6d6174657269616c792d6275646f776c616e65',_utf8mb4 X'4d617465726961c58279206275646f776c616e65',parent.id,530,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6174657269616c79206275646f776c616e65',_utf8mb4 X'4d617465726961c58279206275646f776c616e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65' AND slug=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'63656d656e742d692d7a617072617779',_utf8mb4 X'63656d656e742d692d7a617072617779',_utf8mb4 X'43656d656e742069207a617072617779',parent.id,540,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'63656d656e742069207a617072617779',_utf8mb4 X'43656d656e742069207a617072617779' FROM categories
        WHERE reference_key=_utf8mb4 X'63656d656e742d692d7a617072617779' AND slug=_utf8mb4 X'63656d656e742d692d7a617072617779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'626c6f637a6b692d692d6365676c79',_utf8mb4 X'626c6f637a6b692d692d6365676c79',_utf8mb4 X'426c6f637a6b69206920636567c58279',parent.id,550,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'626c6f637a6b692069206365676c79',_utf8mb4 X'426c6f637a6b69206920636567c58279' FROM categories
        WHERE reference_key=_utf8mb4 X'626c6f637a6b692d692d6365676c79' AND slug=_utf8mb4 X'626c6f637a6b692d692d6365676c79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'647265776e6f2d6b6f6e737472756b63796a6e65',_utf8mb4 X'647265776e6f2d6b6f6e737472756b63796a6e65',_utf8mb4 X'447265776e6f206b6f6e737472756b63796a6e65',parent.id,560,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'647265776e6f206b6f6e737472756b63796a6e65',_utf8mb4 X'447265776e6f206b6f6e737472756b63796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'647265776e6f2d6b6f6e737472756b63796a6e65' AND slug=_utf8mb4 X'647265776e6f2d6b6f6e737472756b63796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7374616c2d7a62726f6a656e696f7761',_utf8mb4 X'7374616c2d7a62726f6a656e696f7761',_utf8mb4 X'5374616c207a62726f6a656e696f7761',parent.id,570,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7374616c207a62726f6a656e696f7761',_utf8mb4 X'5374616c207a62726f6a656e696f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'7374616c2d7a62726f6a656e696f7761' AND slug=_utf8mb4 X'7374616c2d7a62726f6a656e696f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'697a6f6c61636a65',_utf8mb4 X'697a6f6c61636a65',_utf8mb4 X'497a6f6c61636a65',parent.id,580,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'697a6f6c61636a65',_utf8mb4 X'497a6f6c61636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'697a6f6c61636a65' AND slug=_utf8mb4 X'697a6f6c61636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'656c657761636a65',_utf8mb4 X'656c657761636a65',_utf8mb4 X'456c657761636a65',parent.id,590,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'656c657761636a65',_utf8mb4 X'456c657761636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'656c657761636a65' AND slug=_utf8mb4 X'656c657761636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6461636879',_utf8mb4 X'6461636879',_utf8mb4 X'4461636879',parent.id,600,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6461636879',_utf8mb4 X'4461636879' FROM categories
        WHERE reference_key=_utf8mb4 X'6461636879' AND slug=_utf8mb4 X'6461636879';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79',_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79',_utf8mb4 X'4e61727ac499647a69612069206d61737a796e79',parent.id,610,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61727a65647a69612069206d61737a796e79',_utf8mb4 X'4e61727ac499647a69612069206d61737a796e79' FROM categories
        WHERE reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79' AND slug=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e61727a65647a69612d7265637a6e65',_utf8mb4 X'6e61727a65647a69612d7265637a6e65',_utf8mb4 X'4e61727ac499647a69612072c499637a6e65',parent.id,620,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61727a65647a6961207265637a6e65',_utf8mb4 X'4e61727ac499647a69612072c499637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6e61727a65647a69612d7265637a6e65' AND slug=_utf8mb4 X'6e61727a65647a69612d7265637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'656c656b74726f6e61727a65647a6961',_utf8mb4 X'656c656b74726f6e61727a65647a6961',_utf8mb4 X'456c656b74726f6e61727ac499647a6961',parent.id,630,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'656c656b74726f6e61727a65647a6961',_utf8mb4 X'456c656b74726f6e61727ac499647a6961' FROM categories
        WHERE reference_key=_utf8mb4 X'656c656b74726f6e61727a65647a6961' AND slug=_utf8mb4 X'656c656b74726f6e61727a65647a6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61737a796e792d6275646f776c616e65',_utf8mb4 X'6d61737a796e792d6275646f776c616e65',_utf8mb4 X'4d61737a796e79206275646f776c616e65',parent.id,640,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61737a796e79206275646f776c616e65',_utf8mb4 X'4d61737a796e79206275646f776c616e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61737a796e792d6275646f776c616e65' AND slug=_utf8mb4 X'6d61737a796e792d6275646f776c616e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7275737a746f77616e6961',_utf8mb4 X'7275737a746f77616e6961',_utf8mb4 X'5275737a746f77616e6961',parent.id,650,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7275737a746f77616e6961',_utf8mb4 X'5275737a746f77616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'7275737a746f77616e6961' AND slug=_utf8mb4 X'7275737a746f77616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796e616a656d2d6d61737a796e',_utf8mb4 X'77796e616a656d2d6d61737a796e',_utf8mb4 X'57796e616a656d206d61737a796e',parent.id,660,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796e616a656d206d61737a796e',_utf8mb4 X'57796e616a656d206d61737a796e' FROM categories
        WHERE reference_key=_utf8mb4 X'77796e616a656d2d6d61737a796e' AND slug=_utf8mb4 X'77796e616a656d2d6d61737a796e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d706f6d6961726f7779',_utf8mb4 X'7370727a65742d706f6d6961726f7779',_utf8mb4 X'5370727ac4997420706f6d6961726f7779',parent.id,670,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e61727a65647a69612d692d6d61737a796e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a657420706f6d6961726f7779',_utf8mb4 X'5370727ac4997420706f6d6961726f7779' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d706f6d6961726f7779' AND slug=_utf8mb4 X'7370727a65742d706f6d6961726f7779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965',_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965',_utf8mb4 X'53746f6c61726b612069206f746f637a656e6965',parent.id,680,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73746f6c61726b612069206f746f637a656e6965',_utf8mb4 X'53746f6c61726b612069206f746f637a656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965' AND slug=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73746f6c61726b612d6f6b69656e6e61',_utf8mb4 X'73746f6c61726b612d6f6b69656e6e61',_utf8mb4 X'53746f6c61726b61206f6b69656e6e61',parent.id,690,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73746f6c61726b61206f6b69656e6e61',_utf8mb4 X'53746f6c61726b61206f6b69656e6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'73746f6c61726b612d6f6b69656e6e61' AND slug=_utf8mb4 X'73746f6c61726b612d6f6b69656e6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64727a7769',_utf8mb4 X'64727a7769',_utf8mb4 X'44727a7769',parent.id,700,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64727a7769',_utf8mb4 X'44727a7769' FROM categories
        WHERE reference_key=_utf8mb4 X'64727a7769' AND slug=_utf8mb4 X'64727a7769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6272616d79',_utf8mb4 X'6272616d79',_utf8mb4 X'4272616d79',parent.id,710,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6272616d79',_utf8mb4 X'4272616d79' FROM categories
        WHERE reference_key=_utf8mb4 X'6272616d79' AND slug=_utf8mb4 X'6272616d79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f67726f647a656e6961',_utf8mb4 X'6f67726f647a656e6961',_utf8mb4 X'4f67726f647a656e6961',parent.id,720,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f67726f647a656e6961',_utf8mb4 X'4f67726f647a656e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6f67726f647a656e6961' AND slug=_utf8mb4 X'6f67726f647a656e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f73746b612d6272756b6f7761',_utf8mb4 X'6b6f73746b612d6272756b6f7761',_utf8mb4 X'4b6f73746b61206272756b6f7761',parent.id,730,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f73746b61206272756b6f7761',_utf8mb4 X'4b6f73746b61206272756b6f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f73746b612d6272756b6f7761' AND slug=_utf8mb4 X'6b6f73746b612d6272756b6f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'72796e6e79',_utf8mb4 X'72796e6e79',_utf8mb4 X'52796e6e79',parent.id,740,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'72796e6e79',_utf8mb4 X'52796e6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'72796e6e79' AND slug=_utf8mb4 X'72796e6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f6c6574792d7a65776e6574727a6e65',_utf8mb4 X'726f6c6574792d7a65776e6574727a6e65',_utf8mb4 X'526f6c657479207a65776ec49974727a6e65',parent.id,750,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73746f6c61726b612d692d6f746f637a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f6c657479207a65776e6574727a6e65',_utf8mb4 X'526f6c657479207a65776ec49974727a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'726f6c6574792d7a65776e6574727a6e65' AND slug=_utf8mb4 X'726f6c6574792d7a65776e6574727a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776e6574727a612d692d696e7374616c61636a65',_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65',_utf8mb4 X'576ec49974727a61206920696e7374616c61636a65',parent.id,760,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776e6574727a61206920696e7374616c61636a65',_utf8mb4 X'576ec49974727a61206920696e7374616c61636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65' AND slug=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e7374616c61636a652d656c656b747279637a6e65',_utf8mb4 X'696e7374616c61636a652d656c656b747279637a6e65',_utf8mb4 X'496e7374616c61636a6520656c656b747279637a6e65',parent.id,770,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e7374616c61636a6520656c656b747279637a6e65',_utf8mb4 X'496e7374616c61636a6520656c656b747279637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'696e7374616c61636a652d656c656b747279637a6e65' AND slug=_utf8mb4 X'696e7374616c61636a652d656c656b747279637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e7374616c61636a652d776f646e65',_utf8mb4 X'696e7374616c61636a652d776f646e65',_utf8mb4 X'496e7374616c61636a6520776f646e65',parent.id,780,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e7374616c61636a6520776f646e65',_utf8mb4 X'496e7374616c61636a6520776f646e65' FROM categories
        WHERE reference_key=_utf8mb4 X'696e7374616c61636a652d776f646e65' AND slug=_utf8mb4 X'696e7374616c61636a652d776f646e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f67727a6577616e6965',_utf8mb4 X'6f67727a6577616e6965',_utf8mb4 X'4f67727a6577616e6965',parent.id,790,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f67727a6577616e6965',_utf8mb4 X'4f67727a6577616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6f67727a6577616e6965' AND slug=_utf8mb4 X'6f67727a6577616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d6c617a69656e656b',_utf8mb4 X'7779706f73617a656e69652d6c617a69656e656b',_utf8mb4 X'5779706f7361c5bc656e696520c582617a69656e656b',parent.id,800,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e6965206c617a69656e656b',_utf8mb4 X'5779706f7361c5bc656e696520c582617a69656e656b' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d6c617a69656e656b' AND slug=_utf8mb4 X'7779706f73617a656e69652d6c617a69656e656b';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f646c6f6769',_utf8mb4 X'706f646c6f6769',_utf8mb4 X'506f64c5826f6769',parent.id,810,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f646c6f6769',_utf8mb4 X'506f64c5826f6769' FROM categories
        WHERE reference_key=_utf8mb4 X'706f646c6f6769' AND slug=_utf8mb4 X'706f646c6f6769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'676c61647a69652d692d6661726279',_utf8mb4 X'676c61647a69652d692d6661726279',_utf8mb4 X'47c58261647a69652069206661726279',parent.id,820,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'676c61647a69652069206661726279',_utf8mb4 X'47c58261647a69652069206661726279' FROM categories
        WHERE reference_key=_utf8mb4 X'676c61647a69652d692d6661726279' AND slug=_utf8mb4 X'676c61647a69652d692d6661726279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f7a6f7374616c652d6d6174657269616c79',_utf8mb4 X'706f7a6f7374616c652d6d6174657269616c79',_utf8mb4 X'506f7a6f737461c58265206d617465726961c58279',parent.id,830,_utf8mb4 X'746f6f6c',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776e6574727a612d692d696e7374616c61636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f7a6f7374616c65206d6174657269616c79',_utf8mb4 X'506f7a6f737461c58265206d617465726961c58279' FROM categories
        WHERE reference_key=_utf8mb4 X'706f7a6f7374616c652d6d6174657269616c79' AND slug=_utf8mb4 X'706f7a6f7374616c652d6d6174657269616c79';

UPDATE categories SET reference_key=_utf8mb4 X'6e6965727563686f6d6f736369', sort_order=840, icon=_utf8mb4 X'686f6d65', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6e6965727563686f6d6f736369' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6965727563686f6d6f736369',_utf8mb4 X'6e6965727563686f6d6f736369',_utf8mb4 X'4e6965727563686f6d6fc59b6369',NULL,840,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e6965727563686f6d6f736369',_utf8mb4 X'4e6965727563686f6d6fc59b6369' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f736369' AND slug=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6965737a6b616e6961',_utf8mb4 X'6d6965737a6b616e6961',_utf8mb4 X'4d6965737a6b616e6961',parent.id,850,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6965737a6b616e6961',_utf8mb4 X'4d6965737a6b616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6965737a6b616e6961' AND slug=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6965737a6b616e69612d6e612d7370727a6564617a',_utf8mb4 X'6d6965737a6b616e69612d6e612d7370727a6564617a',_utf8mb4 X'4d6965737a6b616e6961206e61207370727a656461c5bc',parent.id,860,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6965737a6b616e6961206e61207370727a6564617a',_utf8mb4 X'4d6965737a6b616e6961206e61207370727a656461c5bc' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d7370727a6564617a' AND slug=_utf8mb4 X'6d6965737a6b616e69612d6e612d7370727a6564617a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d',_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d',_utf8mb4 X'4d6965737a6b616e6961206e612077796e616a656d',parent.id,870,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6965737a6b616e6961206e612077796e616a656d',_utf8mb4 X'4d6965737a6b616e6961206e612077796e616a656d' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d' AND slug=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6177616c65726b69',_utf8mb4 X'6b6177616c65726b69',_utf8mb4 X'4b6177616c65726b69',parent.id,880,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6177616c65726b69',_utf8mb4 X'4b6177616c65726b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6177616c65726b69' AND slug=_utf8mb4 X'6b6177616c65726b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6170617274616d656e74792d696e776573747963796a6e65',_utf8mb4 X'6170617274616d656e74792d696e776573747963796a6e65',_utf8mb4 X'4170617274616d656e747920696e776573747963796a6e65',parent.id,890,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6170617274616d656e747920696e776573747963796a6e65',_utf8mb4 X'4170617274616d656e747920696e776573747963796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6170617274616d656e74792d696e776573747963796a6e65' AND slug=_utf8mb4 X'6170617274616d656e74792d696e776573747963796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6b6f6a65',_utf8mb4 X'706f6b6f6a65',_utf8mb4 X'506f6b6f6a65',parent.id,900,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6b6f6a65',_utf8mb4 X'506f6b6f6a65' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6b6f6a65' AND slug=_utf8mb4 X'706f6b6f6a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d79',_utf8mb4 X'646f6d79',_utf8mb4 X'446f6d79',parent.id,910,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d79',_utf8mb4 X'446f6d79' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d79' AND slug=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d792d6e612d7370727a6564617a',_utf8mb4 X'646f6d792d6e612d7370727a6564617a',_utf8mb4 X'446f6d79206e61207370727a656461c5bc',parent.id,920,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d79206e61207370727a6564617a',_utf8mb4 X'446f6d79206e61207370727a656461c5bc' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d792d6e612d7370727a6564617a' AND slug=_utf8mb4 X'646f6d792d6e612d7370727a6564617a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d792d6e612d77796e616a656d',_utf8mb4 X'646f6d792d6e612d77796e616a656d',_utf8mb4 X'446f6d79206e612077796e616a656d',parent.id,930,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d79206e612077796e616a656d',_utf8mb4 X'446f6d79206e612077796e616a656d' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d792d6e612d77796e616a656d' AND slug=_utf8mb4 X'646f6d792d6e612d77796e616a656d';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d792d6c65746e69736b6f7765',_utf8mb4 X'646f6d792d6c65746e69736b6f7765',_utf8mb4 X'446f6d79206c65746e69736b6f7765',parent.id,940,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d79206c65746e69736b6f7765',_utf8mb4 X'446f6d79206c65746e69736b6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d792d6c65746e69736b6f7765' AND slug=_utf8mb4 X'646f6d792d6c65746e69736b6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7365676d656e74792d692d626c697a6e69616b69',_utf8mb4 X'7365676d656e74792d692d626c697a6e69616b69',_utf8mb4 X'5365676d656e7479206920626c69c5ba6e69616b69',parent.id,950,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7365676d656e7479206920626c697a6e69616b69',_utf8mb4 X'5365676d656e7479206920626c69c5ba6e69616b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7365676d656e74792d692d626c697a6e69616b69' AND slug=_utf8mb4 X'7365676d656e74792d692d626c697a6e69616b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'647a69616c6b69',_utf8mb4 X'647a69616c6b69',_utf8mb4 X'447a6961c5826b69',parent.id,960,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'647a69616c6b69',_utf8mb4 X'447a6961c5826b69' FROM categories
        WHERE reference_key=_utf8mb4 X'647a69616c6b69' AND slug=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'647a69616c6b692d6275646f776c616e65',_utf8mb4 X'647a69616c6b692d6275646f776c616e65',_utf8mb4 X'447a6961c5826b69206275646f776c616e65',parent.id,970,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'647a69616c6b69206275646f776c616e65',_utf8mb4 X'447a6961c5826b69206275646f776c616e65' FROM categories
        WHERE reference_key=_utf8mb4 X'647a69616c6b692d6275646f776c616e65' AND slug=_utf8mb4 X'647a69616c6b692d6275646f776c616e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'647a69616c6b692d72656b72656163796a6e65',_utf8mb4 X'647a69616c6b692d72656b72656163796a6e65',_utf8mb4 X'447a6961c5826b692072656b72656163796a6e65',parent.id,980,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'647a69616c6b692072656b72656163796a6e65',_utf8mb4 X'447a6961c5826b692072656b72656163796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'647a69616c6b692d72656b72656163796a6e65' AND slug=_utf8mb4 X'647a69616c6b692d72656b72656163796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'647a69616c6b692d726f6c6e65',_utf8mb4 X'647a69616c6b692d726f6c6e65',_utf8mb4 X'447a6961c5826b6920726f6c6e65',parent.id,990,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'647a69616c6b6920726f6c6e65',_utf8mb4 X'447a6961c5826b6920726f6c6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'647a69616c6b692d726f6c6e65' AND slug=_utf8mb4 X'647a69616c6b692d726f6c6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6772756e74792d696e776573747963796a6e65',_utf8mb4 X'6772756e74792d696e776573747963796a6e65',_utf8mb4 X'4772756e747920696e776573747963796a6e65',parent.id,1000,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6772756e747920696e776573747963796a6e65',_utf8mb4 X'4772756e747920696e776573747963796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6772756e74792d696e776573747963796a6e65' AND slug=_utf8mb4 X'6772756e74792d696e776573747963796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65',_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65',_utf8mb4 X'4e6965727563686f6d6fc59b6369206b6f6d657263796a6e65',parent.id,1010,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e6965727563686f6d6f736369206b6f6d657263796a6e65',_utf8mb4 X'4e6965727563686f6d6fc59b6369206b6f6d657263796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65' AND slug=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6f6b616c652d75736c75676f7765',_utf8mb4 X'6c6f6b616c652d75736c75676f7765',_utf8mb4 X'4c6f6b616c65207573c58275676f7765',parent.id,1020,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c6f6b616c652075736c75676f7765',_utf8mb4 X'4c6f6b616c65207573c58275676f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6f6b616c652d75736c75676f7765' AND slug=_utf8mb4 X'6c6f6b616c652d75736c75676f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6269757261',_utf8mb4 X'6269757261',_utf8mb4 X'4269757261',parent.id,1030,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6269757261',_utf8mb4 X'4269757261' FROM categories
        WHERE reference_key=_utf8mb4 X'6269757261' AND slug=_utf8mb4 X'6269757261';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6167617a796e79',_utf8mb4 X'6d6167617a796e79',_utf8mb4 X'4d6167617a796e79',parent.id,1040,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6167617a796e79',_utf8mb4 X'4d6167617a796e79' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6167617a796e79' AND slug=_utf8mb4 X'6d6167617a796e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'68616c652d70726f64756b63796a6e65',_utf8mb4 X'68616c652d70726f64756b63796a6e65',_utf8mb4 X'48616c652070726f64756b63796a6e65',parent.id,1050,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'68616c652070726f64756b63796a6e65',_utf8mb4 X'48616c652070726f64756b63796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'68616c652d70726f64756b63796a6e65' AND slug=_utf8mb4 X'68616c652d70726f64756b63796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'627564796e6b692d6b6f6d657263796a6e65',_utf8mb4 X'627564796e6b692d6b6f6d657263796a6e65',_utf8mb4 X'427564796e6b69206b6f6d657263796a6e65',parent.id,1060,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'627564796e6b69206b6f6d657263796a6e65',_utf8mb4 X'427564796e6b69206b6f6d657263796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'627564796e6b692d6b6f6d657263796a6e65' AND slug=_utf8mb4 X'627564796e6b692d6b6f6d657263796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765',_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765',_utf8mb4 X'47617261c5bc652069206d69656a736361207061726b696e676f7765',parent.id,1070,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'676172617a652069206d69656a736361207061726b696e676f7765',_utf8mb4 X'47617261c5bc652069206d69656a736361207061726b696e676f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765' AND slug=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'676172617a65',_utf8mb4 X'676172617a65',_utf8mb4 X'47617261c5bc65',parent.id,1080,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'676172617a65',_utf8mb4 X'47617261c5bc65' FROM categories
        WHERE reference_key=_utf8mb4 X'676172617a65' AND slug=_utf8mb4 X'676172617a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d69656a7363612d7061726b696e676f7765',_utf8mb4 X'6d69656a7363612d7061726b696e676f7765',_utf8mb4 X'4d69656a736361207061726b696e676f7765',parent.id,1090,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d69656a736361207061726b696e676f7765',_utf8mb4 X'4d69656a736361207061726b696e676f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6d69656a7363612d7061726b696e676f7765' AND slug=_utf8mb4 X'6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d69656a7363612d706f73746f6a6f77652d772d676172617a6163682d706f647a69656d6e796368',_utf8mb4 X'6d69656a7363612d706f73746f6a6f77652d772d676172617a6163682d706f647a69656d6e796368',_utf8mb4 X'4d69656a73636120706f73746f6a6f776520772067617261c5bc61636820706f647a69656d6e796368',parent.id,1100,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d69656a73636120706f73746f6a6f7765207720676172617a61636820706f647a69656d6e796368',_utf8mb4 X'4d69656a73636120706f73746f6a6f776520772067617261c5bc61636820706f647a69656d6e796368' FROM categories
        WHERE reference_key=_utf8mb4 X'6d69656a7363612d706f73746f6a6f77652d772d676172617a6163682d706f647a69656d6e796368' AND slug=_utf8mb4 X'6d69656a7363612d706f73746f6a6f77652d772d676172617a6163682d706f647a69656d6e796368';

UPDATE categories SET reference_key=_utf8mb4 X'6d6f746f72797a61636a61', sort_order=1110, icon=_utf8mb4 X'636172', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6d6f746f72797a61636a61' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f746f72797a61636a61',_utf8mb4 X'6d6f746f72797a61636a61',_utf8mb4 X'4d6f746f72797a61636a61',NULL,1110,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f746f72797a61636a61',_utf8mb4 X'4d6f746f72797a61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f746f72797a61636a61' AND slug=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73616d6f63686f6479',_utf8mb4 X'73616d6f63686f6479',_utf8mb4 X'53616d6f63686f6479',parent.id,1120,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73616d6f63686f6479',_utf8mb4 X'53616d6f63686f6479' FROM categories
        WHERE reference_key=_utf8mb4 X'73616d6f63686f6479' AND slug=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73616d6f63686f64792d6f736f626f7765',_utf8mb4 X'73616d6f63686f64792d6f736f626f7765',_utf8mb4 X'53616d6f63686f6479206f736f626f7765',parent.id,1130,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73616d6f63686f6479206f736f626f7765',_utf8mb4 X'53616d6f63686f6479206f736f626f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d6f736f626f7765' AND slug=_utf8mb4 X'73616d6f63686f64792d6f736f626f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73616d6f63686f64792d646f73746177637a65',_utf8mb4 X'73616d6f63686f64792d646f73746177637a65',_utf8mb4 X'53616d6f63686f647920646f73746177637a65',parent.id,1140,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73616d6f63686f647920646f73746177637a65',_utf8mb4 X'53616d6f63686f647920646f73746177637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d646f73746177637a65' AND slug=_utf8mb4 X'73616d6f63686f64792d646f73746177637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73616d6f63686f64792d6369657a61726f7765',_utf8mb4 X'73616d6f63686f64792d6369657a61726f7765',_utf8mb4 X'53616d6f63686f6479206369c499c5bc61726f7765',parent.id,1150,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73616d6f63686f6479206369657a61726f7765',_utf8mb4 X'53616d6f63686f6479206369c499c5bc61726f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d6369657a61726f7765' AND slug=_utf8mb4 X'73616d6f63686f64792d6369657a61726f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6175746f627573792d692d62757379',_utf8mb4 X'6175746f627573792d692d62757379',_utf8mb4 X'4175746f6275737920692062757379',parent.id,1160,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6175746f6275737920692062757379',_utf8mb4 X'4175746f6275737920692062757379' FROM categories
        WHERE reference_key=_utf8mb4 X'6175746f627573792d692d62757379' AND slug=_utf8mb4 X'6175746f627573792d692d62757379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6a65646e6f736c6164792d692d7175616479',_utf8mb4 X'6a65646e6f736c6164792d692d7175616479',_utf8mb4 X'4a65646e6fc59b6c6164792069207175616479',parent.id,1170,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6a65646e6f736c6164792069207175616479',_utf8mb4 X'4a65646e6fc59b6c6164792069207175616479' FROM categories
        WHERE reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479' AND slug=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f746f63796b6c65',_utf8mb4 X'6d6f746f63796b6c65',_utf8mb4 X'4d6f746f63796b6c65',parent.id,1180,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f746f63796b6c65',_utf8mb4 X'4d6f746f63796b6c65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f746f63796b6c65' AND slug=_utf8mb4 X'6d6f746f63796b6c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'736b7574657279',_utf8mb4 X'736b7574657279',_utf8mb4 X'536b7574657279',parent.id,1190,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736b7574657279',_utf8mb4 X'536b7574657279' FROM categories
        WHERE reference_key=_utf8mb4 X'736b7574657279' AND slug=_utf8mb4 X'736b7574657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7175616479',_utf8mb4 X'7175616479',_utf8mb4 X'5175616479',parent.id,1200,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7175616479',_utf8mb4 X'5175616479' FROM categories
        WHERE reference_key=_utf8mb4 X'7175616479' AND slug=_utf8mb4 X'7175616479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f746f726f77657279',_utf8mb4 X'6d6f746f726f77657279',_utf8mb4 X'4d6f746f726f77657279',parent.id,1210,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f746f726f77657279',_utf8mb4 X'4d6f746f726f77657279' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f746f726f77657279' AND slug=_utf8mb4 X'6d6f746f726f77657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'747572797374796b612d692d7472616e73706f7274',_utf8mb4 X'747572797374796b612d692d7472616e73706f7274',_utf8mb4 X'547572797374796b612069207472616e73706f7274',parent.id,1220,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'747572797374796b612069207472616e73706f7274',_utf8mb4 X'547572797374796b612069207472616e73706f7274' FROM categories
        WHERE reference_key=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274' AND slug=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a79637a657079',_utf8mb4 X'70727a79637a657079',_utf8mb4 X'50727a79637a657079',parent.id,1230,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a79637a657079',_utf8mb4 X'50727a79637a657079' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a79637a657079' AND slug=_utf8mb4 X'70727a79637a657079';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b616d70657279',_utf8mb4 X'6b616d70657279',_utf8mb4 X'4b616d70657279',parent.id,1240,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b616d70657279',_utf8mb4 X'4b616d70657279' FROM categories
        WHERE reference_key=_utf8mb4 X'6b616d70657279' AND slug=_utf8mb4 X'6b616d70657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6a617a64792d737065636a616c69737479637a6e65',_utf8mb4 X'706f6a617a64792d737065636a616c69737479637a6e65',_utf8mb4 X'506f6a617a647920737065636a616c69737479637a6e65',parent.id,1250,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6a617a647920737065636a616c69737479637a6e65',_utf8mb4 X'506f6a617a647920737065636a616c69737479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6a617a64792d737065636a616c69737479637a6e65' AND slug=_utf8mb4 X'706f6a617a64792d737065636a616c69737479637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796e616a656d2d706f6a617a646f77',_utf8mb4 X'77796e616a656d2d706f6a617a646f77',_utf8mb4 X'57796e616a656d20706f6a617a64c3b377',parent.id,1260,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b612d692d7472616e73706f7274';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796e616a656d20706f6a617a646f77',_utf8mb4 X'57796e616a656d20706f6a617a64c3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'77796e616a656d2d706f6a617a646f77' AND slug=_utf8mb4 X'77796e616a656d2d706f6a617a646f77';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a657363692d692d7779706f73617a656e6965',_utf8mb4 X'637a657363692d692d7779706f73617a656e6965',_utf8mb4 X'437ac499c59b63692069207779706f7361c5bc656e6965',parent.id,1270,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a657363692069207779706f73617a656e6965',_utf8mb4 X'437ac499c59b63692069207779706f7361c5bc656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965' AND slug=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a657363692d73616d6f63686f646f7765',_utf8mb4 X'637a657363692d73616d6f63686f646f7765',_utf8mb4 X'437ac499c59b63692073616d6f63686f646f7765',parent.id,1280,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a657363692073616d6f63686f646f7765',_utf8mb4 X'437ac499c59b63692073616d6f63686f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'637a657363692d73616d6f63686f646f7765' AND slug=_utf8mb4 X'637a657363692d73616d6f63686f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f706f6e792d692d66656c6769',_utf8mb4 X'6f706f6e792d692d66656c6769',_utf8mb4 X'4f706f6e7920692066656c6769',parent.id,1290,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f706f6e7920692066656c6769',_utf8mb4 X'4f706f6e7920692066656c6769' FROM categories
        WHERE reference_key=_utf8mb4 X'6f706f6e792d692d66656c6769' AND slug=_utf8mb4 X'6f706f6e792d692d66656c6769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616b6365736f7269612d73616d6f63686f646f7765',_utf8mb4 X'616b6365736f7269612d73616d6f63686f646f7765',_utf8mb4 X'416b6365736f7269612073616d6f63686f646f7765',parent.id,1300,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616b6365736f7269612073616d6f63686f646f7765',_utf8mb4 X'416b6365736f7269612073616d6f63686f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'616b6365736f7269612d73616d6f63686f646f7765' AND slug=_utf8mb4 X'616b6365736f7269612d73616d6f63686f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a657363692d6d6f746f63796b6c6f7765',_utf8mb4 X'637a657363692d6d6f746f63796b6c6f7765',_utf8mb4 X'437ac499c59b6369206d6f746f63796b6c6f7765',parent.id,1310,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a65736369206d6f746f63796b6c6f7765',_utf8mb4 X'437ac499c59b6369206d6f746f63796b6c6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'637a657363692d6d6f746f63796b6c6f7765' AND slug=_utf8mb4 X'637a657363692d6d6f746f63796b6c6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'626167617a6e696b692d73616d6f63686f646f7765',_utf8mb4 X'626167617a6e696b692d73616d6f63686f646f7765',_utf8mb4 X'42616761c5bc6e696b692073616d6f63686f646f7765',parent.id,1320,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'626167617a6e696b692073616d6f63686f646f7765',_utf8mb4 X'42616761c5bc6e696b692073616d6f63686f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'626167617a6e696b692d73616d6f63686f646f7765' AND slug=_utf8mb4 X'626167617a6e696b692d73616d6f63686f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'736572776973792d73616d6f63686f646f7765',_utf8mb4 X'736572776973792d73616d6f63686f646f7765',_utf8mb4 X'536572776973792073616d6f63686f646f7765',parent.id,1330,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f746f72797a61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736572776973792073616d6f63686f646f7765',_utf8mb4 X'536572776973792073616d6f63686f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'736572776973792d73616d6f63686f646f7765' AND slug=_utf8mb4 X'736572776973792d73616d6f63686f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d656368616e696b612d73616d6f63686f646f7761',_utf8mb4 X'6d656368616e696b612d73616d6f63686f646f7761',_utf8mb4 X'4d656368616e696b612073616d6f63686f646f7761',parent.id,1340,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'736572776973792d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d656368616e696b612073616d6f63686f646f7761',_utf8mb4 X'4d656368616e696b612073616d6f63686f646f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'6d656368616e696b612d73616d6f63686f646f7761' AND slug=_utf8mb4 X'6d656368616e696b612d73616d6f63686f646f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77756c6b616e697a61636a61',_utf8mb4 X'77756c6b616e697a61636a61',_utf8mb4 X'57756c6b616e697a61636a61',parent.id,1350,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'736572776973792d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77756c6b616e697a61636a61',_utf8mb4 X'57756c6b616e697a61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'77756c6b616e697a61636a61' AND slug=_utf8mb4 X'77756c6b616e697a61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'626c61636861727374776f2d692d6c616b6965726e696374776f',_utf8mb4 X'626c61636861727374776f2d692d6c616b6965726e696374776f',_utf8mb4 X'426c61636861727374776f2069206c616b6965726e696374776f',parent.id,1360,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'736572776973792d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'626c61636861727374776f2069206c616b6965726e696374776f',_utf8mb4 X'426c61636861727374776f2069206c616b6965726e696374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'626c61636861727374776f2d692d6c616b6965726e696374776f' AND slug=_utf8mb4 X'626c61636861727374776f2d692d6c616b6965726e696374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64657461696c696e672d73616d6f63686f646f7779',_utf8mb4 X'64657461696c696e672d73616d6f63686f646f7779',_utf8mb4 X'44657461696c696e672073616d6f63686f646f7779',parent.id,1370,_utf8mb4 X'636172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'736572776973792d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64657461696c696e672073616d6f63686f646f7779',_utf8mb4 X'44657461696c696e672073616d6f63686f646f7779' FROM categories
        WHERE reference_key=_utf8mb4 X'64657461696c696e672d73616d6f63686f646f7779' AND slug=_utf8mb4 X'64657461696c696e672d73616d6f63686f646f7779';

UPDATE categories SET reference_key=_utf8mb4 X'7072616361', sort_order=1380, icon=_utf8mb4 X'627269656663617365', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'7072616361' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7072616361',_utf8mb4 X'7072616361',_utf8mb4 X'5072616361',NULL,1380,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7072616361',_utf8mb4 X'5072616361' FROM categories
        WHERE reference_key=_utf8mb4 X'7072616361' AND slug=_utf8mb4 X'7072616361';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a656d79736c2d692d6275646f7761',_utf8mb4 X'70727a656d79736c2d692d6275646f7761',_utf8mb4 X'50727a656d7973c5822069206275646f7761',parent.id,1390,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a656d79736c2069206275646f7761',_utf8mb4 X'50727a656d7973c5822069206275646f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761' AND slug=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6275646f776e696374776f',_utf8mb4 X'6275646f776e696374776f',_utf8mb4 X'4275646f776e696374776f',parent.id,1400,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6275646f776e696374776f',_utf8mb4 X'4275646f776e696374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'6275646f776e696374776f' AND slug=_utf8mb4 X'6275646f776e696374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726f64756b636a61',_utf8mb4 X'70726f64756b636a61',_utf8mb4 X'50726f64756b636a61',parent.id,1410,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726f64756b636a61',_utf8mb4 X'50726f64756b636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'70726f64756b636a61' AND slug=_utf8mb4 X'70726f64756b636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6f67697374796b61',_utf8mb4 X'6c6f67697374796b61',_utf8mb4 X'4c6f67697374796b61',parent.id,1420,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c6f67697374796b61',_utf8mb4 X'4c6f67697374796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6f67697374796b61' AND slug=_utf8mb4 X'6c6f67697374796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f7274',_utf8mb4 X'7472616e73706f7274',_utf8mb4 X'5472616e73706f7274',parent.id,1430,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f7274',_utf8mb4 X'5472616e73706f7274' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f7274' AND slug=_utf8mb4 X'7472616e73706f7274';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726163652d6d6167617a796e6f7765',_utf8mb4 X'70726163652d6d6167617a796e6f7765',_utf8mb4 X'5072616365206d6167617a796e6f7765',parent.id,1440,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7072616365206d6167617a796e6f7765',_utf8mb4 X'5072616365206d6167617a796e6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'70726163652d6d6167617a796e6f7765' AND slug=_utf8mb4 X'70726163652d6d6167617a796e6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7574727a796d616e69652d7275636875',_utf8mb4 X'7574727a796d616e69652d7275636875',_utf8mb4 X'5574727a796d616e6965207275636875',parent.id,1450,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a656d79736c2d692d6275646f7761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7574727a796d616e6965207275636875',_utf8mb4 X'5574727a796d616e6965207275636875' FROM categories
        WHERE reference_key=_utf8mb4 X'7574727a796d616e69652d7275636875' AND slug=_utf8mb4 X'7574727a796d616e69652d7275636875';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'68616e64656c2d692d75736c756769',_utf8mb4 X'68616e64656c2d692d75736c756769',_utf8mb4 X'48616e64656c2069207573c582756769',parent.id,1460,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'68616e64656c20692075736c756769',_utf8mb4 X'48616e64656c2069207573c582756769' FROM categories
        WHERE reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769' AND slug=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'67617374726f6e6f6d6961',_utf8mb4 X'67617374726f6e6f6d6961',_utf8mb4 X'47617374726f6e6f6d6961',parent.id,1470,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'67617374726f6e6f6d6961',_utf8mb4 X'47617374726f6e6f6d6961' FROM categories
        WHERE reference_key=_utf8mb4 X'67617374726f6e6f6d6961' AND slug=_utf8mb4 X'67617374726f6e6f6d6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'68616e64656c',_utf8mb4 X'68616e64656c',_utf8mb4 X'48616e64656c',parent.id,1480,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'68616e64656c',_utf8mb4 X'48616e64656c' FROM categories
        WHERE reference_key=_utf8mb4 X'68616e64656c' AND slug=_utf8mb4 X'68616e64656c';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62736c7567612d6b6c69656e7461',_utf8mb4 X'6f62736c7567612d6b6c69656e7461',_utf8mb4 X'4f6273c582756761206b6c69656e7461',parent.id,1490,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f62736c756761206b6c69656e7461',_utf8mb4 X'4f6273c582756761206b6c69656e7461' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62736c7567612d6b6c69656e7461' AND slug=_utf8mb4 X'6f62736c7567612d6b6c69656e7461';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a6564617a',_utf8mb4 X'7370727a6564617a',_utf8mb4 X'5370727a656461c5bc',parent.id,1500,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6564617a',_utf8mb4 X'5370727a656461c5bc' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a6564617a' AND slug=_utf8mb4 X'7370727a6564617a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f6368726f6e61',_utf8mb4 X'6f6368726f6e61',_utf8mb4 X'4f6368726f6e61',parent.id,1510,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f6368726f6e61',_utf8mb4 X'4f6368726f6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'6f6368726f6e61' AND slug=_utf8mb4 X'6f6368726f6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a6174616e6965',_utf8mb4 X'7370727a6174616e6965',_utf8mb4 X'5370727ac48574616e6965',parent.id,1520,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'68616e64656c2d692d75736c756769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6174616e6965',_utf8mb4 X'5370727ac48574616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a6174616e6965' AND slug=_utf8mb4 X'7370727a6174616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'626975726f2d692d746563686e6f6c6f676965',_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965',_utf8mb4 X'426975726f206920746563686e6f6c6f676965',parent.id,1530,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'626975726f206920746563686e6f6c6f676965',_utf8mb4 X'426975726f206920746563686e6f6c6f676965' FROM categories
        WHERE reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965' AND slug=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'61646d696e6973747261636a61',_utf8mb4 X'61646d696e6973747261636a61',_utf8mb4 X'41646d696e6973747261636a61',parent.id,1540,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'61646d696e6973747261636a61',_utf8mb4 X'41646d696e6973747261636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'61646d696e6973747261636a61' AND slug=_utf8mb4 X'61646d696e6973747261636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6974',_utf8mb4 X'6974',_utf8mb4 X'4954',parent.id,1550,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6974',_utf8mb4 X'4954' FROM categories
        WHERE reference_key=_utf8mb4 X'6974' AND slug=_utf8mb4 X'6974';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61726b6574696e67',_utf8mb4 X'6d61726b6574696e67',_utf8mb4 X'4d61726b6574696e67',parent.id,1560,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61726b6574696e67',_utf8mb4 X'4d61726b6574696e67' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61726b6574696e67' AND slug=_utf8mb4 X'6d61726b6574696e67';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66696e616e7365',_utf8mb4 X'66696e616e7365',_utf8mb4 X'46696e616e7365',parent.id,1570,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66696e616e7365',_utf8mb4 X'46696e616e7365' FROM categories
        WHERE reference_key=_utf8mb4 X'66696e616e7365' AND slug=_utf8mb4 X'66696e616e7365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a61736f62792d6c75647a6b6965',_utf8mb4 X'7a61736f62792d6c75647a6b6965',_utf8mb4 X'5a61736f6279206c75647a6b6965',parent.id,1580,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a61736f6279206c75647a6b6965',_utf8mb4 X'5a61736f6279206c75647a6b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'7a61736f62792d6c75647a6b6965' AND slug=_utf8mb4 X'7a61736f62792d6c75647a6b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616e616c6974796b61',_utf8mb4 X'616e616c6974796b61',_utf8mb4 X'416e616c6974796b61',parent.id,1590,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'626975726f2d692d746563686e6f6c6f676965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616e616c6974796b61',_utf8mb4 X'416e616c6974796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'616e616c6974796b61' AND slug=_utf8mb4 X'616e616c6974796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61',_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61',_utf8mb4 X'53656b746f72207075626c69637a6e792069206f7069656b61',parent.id,1600,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73656b746f72207075626c69637a6e792069206f7069656b61',_utf8mb4 X'53656b746f72207075626c69637a6e792069206f7069656b61' FROM categories
        WHERE reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61' AND slug=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b612d6564756b61636a61',_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b612d6564756b61636a61',_utf8mb4 X'4564756b61636a61',parent.id,1610,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6564756b61636a61',_utf8mb4 X'4564756b61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b612d6564756b61636a61' AND slug=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b612d6564756b61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65647963796e61',_utf8mb4 X'6d65647963796e61',_utf8mb4 X'4d65647963796e61',parent.id,1620,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65647963796e61',_utf8mb4 X'4d65647963796e61' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65647963796e61' AND slug=_utf8mb4 X'6d65647963796e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d692d706f6d6f632d73706f6c65637a6e61',_utf8mb4 X'6f7069656b612d692d706f6d6f632d73706f6c65637a6e61',_utf8mb4 X'4f7069656b61206920706f6d6f632073706fc58265637a6e61',parent.id,1630,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b61206920706f6d6f632073706f6c65637a6e61',_utf8mb4 X'4f7069656b61206920706f6d6f632073706fc58265637a6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d692d706f6d6f632d73706f6c65637a6e61' AND slug=_utf8mb4 X'6f7069656b612d692d706f6d6f632d73706f6c65637a6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b756c747572612d692d696e7374797475636a65',_utf8mb4 X'6b756c747572612d692d696e7374797475636a65',_utf8mb4 X'4b756c74757261206920696e7374797475636a65',parent.id,1640,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73656b746f722d7075626c69637a6e792d692d6f7069656b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b756c74757261206920696e7374797475636a65',_utf8mb4 X'4b756c74757261206920696e7374797475636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b756c747572612d692d696e7374797475636a65' AND slug=_utf8mb4 X'6b756c747572612d692d696e7374797475636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965',_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965',_utf8mb4 X'456c61737479637a6e65207a61747275646e69656e6965',parent.id,1650,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'656c61737479637a6e65207a61747275646e69656e6965',_utf8mb4 X'456c61737479637a6e65207a61747275646e69656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965' AND slug=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726163612d646f6461746b6f7761',_utf8mb4 X'70726163612d646f6461746b6f7761',_utf8mb4 X'507261636120646f6461746b6f7761',parent.id,1660,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'707261636120646f6461746b6f7761',_utf8mb4 X'507261636120646f6461746b6f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'70726163612d646f6461746b6f7761' AND slug=_utf8mb4 X'70726163612d646f6461746b6f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726163612d73657a6f6e6f7761',_utf8mb4 X'70726163612d73657a6f6e6f7761',_utf8mb4 X'50726163612073657a6f6e6f7761',parent.id,1670,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726163612073657a6f6e6f7761',_utf8mb4 X'50726163612073657a6f6e6f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'70726163612d73657a6f6e6f7761' AND slug=_utf8mb4 X'70726163612d73657a6f6e6f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7374617a652d692d7072616b74796b69',_utf8mb4 X'7374617a652d692d7072616b74796b69',_utf8mb4 X'537461c5bc652069207072616b74796b69',parent.id,1680,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7374617a652069207072616b74796b69',_utf8mb4 X'537461c5bc652069207072616b74796b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7374617a652d692d7072616b74796b69' AND slug=_utf8mb4 X'7374617a652d692d7072616b74796b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726163612d7a64616c6e61',_utf8mb4 X'70726163612d7a64616c6e61',_utf8mb4 X'5072616361207a64616c6e61',parent.id,1690,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7072616361207a64616c6e61',_utf8mb4 X'5072616361207a64616c6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'70726163612d7a64616c6e61' AND slug=_utf8mb4 X'70726163612d7a64616c6e61';

UPDATE categories SET reference_key=_utf8mb4 X'646f6d2d692d6f67726f64', sort_order=1700, icon=_utf8mb4 X'686f6d65', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'646f6d2d692d6f67726f64' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d2d692d6f67726f64',_utf8mb4 X'646f6d2d692d6f67726f64',_utf8mb4 X'446f6d2069206f6772c3b364',NULL,1700,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d2069206f67726f64',_utf8mb4 X'446f6d2069206f6772c3b364' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d2d692d6f67726f64' AND slug=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d646f6d75',_utf8mb4 X'6d65626c652d646f2d646f6d75',_utf8mb4 X'4d65626c6520646f20646f6d75',parent.id,1710,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f20646f6d75',_utf8mb4 X'4d65626c6520646f20646f6d75' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75' AND slug=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d6b756368656e6e65',_utf8mb4 X'6d65626c652d6b756368656e6e65',_utf8mb4 X'4d65626c65206b756368656e6e65',parent.id,1720,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c65206b756368656e6e65',_utf8mb4 X'4d65626c65206b756368656e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d6b756368656e6e65' AND slug=_utf8mb4 X'6d65626c652d6b756368656e6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d73616c6f6e75',_utf8mb4 X'6d65626c652d646f2d73616c6f6e75',_utf8mb4 X'4d65626c6520646f2073616c6f6e75',parent.id,1730,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f2073616c6f6e75',_utf8mb4 X'4d65626c6520646f2073616c6f6e75' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d73616c6f6e75' AND slug=_utf8mb4 X'6d65626c652d646f2d73616c6f6e75';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d73797069616c6e69',_utf8mb4 X'6d65626c652d646f2d73797069616c6e69',_utf8mb4 X'4d65626c6520646f2073797069616c6e69',parent.id,1740,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f2073797069616c6e69',_utf8mb4 X'4d65626c6520646f2073797069616c6e69' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d73797069616c6e69' AND slug=_utf8mb4 X'6d65626c652d646f2d73797069616c6e69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d6c617a69656e6b69',_utf8mb4 X'6d65626c652d646f2d6c617a69656e6b69',_utf8mb4 X'4d65626c6520646f20c582617a69656e6b69',parent.id,1750,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f206c617a69656e6b69',_utf8mb4 X'4d65626c6520646f20c582617a69656e6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d6c617a69656e6b69' AND slug=_utf8mb4 X'6d65626c652d646f2d6c617a69656e6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d70727a6564706f6b6f6a75',_utf8mb4 X'6d65626c652d646f2d70727a6564706f6b6f6a75',_utf8mb4 X'4d65626c6520646f2070727a6564706f6b6f6a75',parent.id,1760,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f2070727a6564706f6b6f6a75',_utf8mb4 X'4d65626c6520646f2070727a6564706f6b6f6a75' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d70727a6564706f6b6f6a75' AND slug=_utf8mb4 X'6d65626c652d646f2d70727a6564706f6b6f6a75';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d626975726f7765',_utf8mb4 X'6d65626c652d626975726f7765',_utf8mb4 X'4d65626c6520626975726f7765',parent.id,1770,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520626975726f7765',_utf8mb4 X'4d65626c6520626975726f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d626975726f7765' AND slug=_utf8mb4 X'6d65626c652d626975726f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d776e6574727a',_utf8mb4 X'7779706f73617a656e69652d776e6574727a',_utf8mb4 X'5779706f7361c5bc656e696520776ec49974727a',parent.id,1780,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e696520776e6574727a',_utf8mb4 X'5779706f7361c5bc656e696520776ec49974727a' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a' AND slug=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f73776965746c656e6965',_utf8mb4 X'6f73776965746c656e6965',_utf8mb4 X'4fc59b776965746c656e6965',parent.id,1790,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f73776965746c656e6965',_utf8mb4 X'4fc59b776965746c656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6f73776965746c656e6965' AND slug=_utf8mb4 X'6f73776965746c656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64656b6f7261636a65',_utf8mb4 X'64656b6f7261636a65',_utf8mb4 X'44656b6f7261636a65',parent.id,1800,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64656b6f7261636a65',_utf8mb4 X'44656b6f7261636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'64656b6f7261636a65' AND slug=_utf8mb4 X'64656b6f7261636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74656b7374796c6961',_utf8mb4 X'74656b7374796c6961',_utf8mb4 X'54656b7374796c6961',parent.id,1810,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74656b7374796c6961',_utf8mb4 X'54656b7374796c6961' FROM categories
        WHERE reference_key=_utf8mb4 X'74656b7374796c6961' AND slug=_utf8mb4 X'74656b7374796c6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e61637a796e69612d6b756368656e6e65',_utf8mb4 X'6e61637a796e69612d6b756368656e6e65',_utf8mb4 X'4e61637a796e6961206b756368656e6e65',parent.id,1820,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61637a796e6961206b756368656e6e65',_utf8mb4 X'4e61637a796e6961206b756368656e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6e61637a796e69612d6b756368656e6e65' AND slug=_utf8mb4 X'6e61637a796e69612d6b756368656e6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a6563686f777977616e6965',_utf8mb4 X'70727a6563686f777977616e6965',_utf8mb4 X'50727a6563686f777977616e6965',parent.id,1830,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a6563686f777977616e6965',_utf8mb4 X'50727a6563686f777977616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a6563686f777977616e6965' AND slug=_utf8mb4 X'70727a6563686f777977616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c7573747261',_utf8mb4 X'6c7573747261',_utf8mb4 X'4c7573747261',parent.id,1840,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d776e6574727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c7573747261',_utf8mb4 X'4c7573747261' FROM categories
        WHERE reference_key=_utf8mb4 X'6c7573747261' AND slug=_utf8mb4 X'6c7573747261';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f67726f642d692d726f736c696e79',_utf8mb4 X'6f67726f642d692d726f736c696e79',_utf8mb4 X'4f6772c3b364206920726fc59b6c696e79',parent.id,1850,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f67726f64206920726f736c696e79',_utf8mb4 X'4f6772c3b364206920726fc59b6c696e79' FROM categories
        WHERE reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79' AND slug=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f736c696e792d6f67726f646f7765',_utf8mb4 X'726f736c696e792d6f67726f646f7765',_utf8mb4 X'526fc59b6c696e79206f67726f646f7765',parent.id,1860,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f736c696e79206f67726f646f7765',_utf8mb4 X'526fc59b6c696e79206f67726f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'726f736c696e792d6f67726f646f7765' AND slug=_utf8mb4 X'726f736c696e792d6f67726f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f736c696e792d646f6d6f7765',_utf8mb4 X'726f736c696e792d646f6d6f7765',_utf8mb4 X'526fc59b6c696e7920646f6d6f7765',parent.id,1870,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f736c696e7920646f6d6f7765',_utf8mb4 X'526fc59b6c696e7920646f6d6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'726f736c696e792d646f6d6f7765' AND slug=_utf8mb4 X'726f736c696e792d646f6d6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e61727a65647a69612d6f67726f646f7765',_utf8mb4 X'6e61727a65647a69612d6f67726f646f7765',_utf8mb4 X'4e61727ac499647a6961206f67726f646f7765',parent.id,1880,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61727a65647a6961206f67726f646f7765',_utf8mb4 X'4e61727ac499647a6961206f67726f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6e61727a65647a69612d6f67726f646f7765' AND slug=_utf8mb4 X'6e61727a65647a69612d6f67726f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e617761646e69616e6965',_utf8mb4 X'6e617761646e69616e6965',_utf8mb4 X'4e617761646e69616e6965',parent.id,1890,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e617761646e69616e6965',_utf8mb4 X'4e617761646e69616e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6e617761646e69616e6965' AND slug=_utf8mb4 X'6e617761646e69616e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6e696365',_utf8mb4 X'646f6e696365',_utf8mb4 X'446f6e696365',parent.id,1900,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f67726f642d692d726f736c696e79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6e696365',_utf8mb4 X'446f6e696365' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6e696365' AND slug=_utf8mb4 X'646f6e696365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a',_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a',_utf8mb4 X'4f64706f637a796e656b206e61207a65776ec48574727a',parent.id,1910,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f64706f637a796e656b206e61207a65776e6174727a',_utf8mb4 X'4f64706f637a796e656b206e61207a65776ec48574727a' FROM categories
        WHERE reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a' AND slug=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d6f67726f646f7765',_utf8mb4 X'6d65626c652d6f67726f646f7765',_utf8mb4 X'4d65626c65206f67726f646f7765',parent.id,1920,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c65206f67726f646f7765',_utf8mb4 X'4d65626c65206f67726f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d6f67726f646f7765' AND slug=_utf8mb4 X'6d65626c652d6f67726f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6772696c6c65',_utf8mb4 X'6772696c6c65',_utf8mb4 X'4772696c6c65',parent.id,1930,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6772696c6c65',_utf8mb4 X'4772696c6c65' FROM categories
        WHERE reference_key=_utf8mb4 X'6772696c6c65' AND slug=_utf8mb4 X'6772696c6c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'626173656e79',_utf8mb4 X'626173656e79',_utf8mb4 X'426173656e79',parent.id,1940,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'626173656e79',_utf8mb4 X'426173656e79' FROM categories
        WHERE reference_key=_utf8mb4 X'626173656e79' AND slug=_utf8mb4 X'626173656e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616c74616e79',_utf8mb4 X'616c74616e79',_utf8mb4 X'416c74616e79',parent.id,1950,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616c74616e79',_utf8mb4 X'416c74616e79' FROM categories
        WHERE reference_key=_utf8mb4 X'616c74616e79' AND slug=_utf8mb4 X'616c74616e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70617261736f6c652d692d7a616461737a656e6961',_utf8mb4 X'70617261736f6c652d692d7a616461737a656e6961',_utf8mb4 X'50617261736f6c652069207a616461737a656e6961',parent.id,1960,_utf8mb4 X'686f6d65',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f64706f637a796e656b2d6e612d7a65776e6174727a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70617261736f6c652069207a616461737a656e6961',_utf8mb4 X'50617261736f6c652069207a616461737a656e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'70617261736f6c652d692d7a616461737a656e6961' AND slug=_utf8mb4 X'70617261736f6c652d692d7a616461737a656e6961';

UPDATE categories SET reference_key=_utf8mb4 X'656c656b74726f6e696b61', sort_order=1970, icon=_utf8mb4 X'6d6f6e69746f72', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'656c656b74726f6e696b61' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'656c656b74726f6e696b61',_utf8mb4 X'656c656b74726f6e696b61',_utf8mb4 X'456c656b74726f6e696b61',NULL,1970,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'656c656b74726f6e696b61',_utf8mb4 X'456c656b74726f6e696b61' FROM categories
        WHERE reference_key=_utf8mb4 X'656c656b74726f6e696b61' AND slug=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279',_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279',_utf8mb4 X'54656c65666f6e69612069206b6f6d707574657279',parent.id,1980,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74656c65666f6e69612069206b6f6d707574657279',_utf8mb4 X'54656c65666f6e69612069206b6f6d707574657279' FROM categories
        WHERE reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279' AND slug=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74656c65666f6e79',_utf8mb4 X'74656c65666f6e79',_utf8mb4 X'54656c65666f6e79',parent.id,1990,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74656c65666f6e79',_utf8mb4 X'54656c65666f6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'74656c65666f6e79' AND slug=_utf8mb4 X'74656c65666f6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7461626c657479',_utf8mb4 X'7461626c657479',_utf8mb4 X'5461626c657479',parent.id,2000,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7461626c657479',_utf8mb4 X'5461626c657479' FROM categories
        WHERE reference_key=_utf8mb4 X'7461626c657479' AND slug=_utf8mb4 X'7461626c657479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6d707574657279',_utf8mb4 X'6b6f6d707574657279',_utf8mb4 X'4b6f6d707574657279',parent.id,2010,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6d707574657279',_utf8mb4 X'4b6f6d707574657279' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6d707574657279' AND slug=_utf8mb4 X'6b6f6d707574657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6170746f7079',_utf8mb4 X'6c6170746f7079',_utf8mb4 X'4c6170746f7079',parent.id,2020,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c6170746f7079',_utf8mb4 X'4c6170746f7079' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6170746f7079' AND slug=_utf8mb4 X'6c6170746f7079';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f6e69746f7279',_utf8mb4 X'6d6f6e69746f7279',_utf8mb4 X'4d6f6e69746f7279',parent.id,2030,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f6e69746f7279',_utf8mb4 X'4d6f6e69746f7279' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f6e69746f7279' AND slug=_utf8mb4 X'6d6f6e69746f7279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f647a6573706f6c79',_utf8mb4 X'706f647a6573706f6c79',_utf8mb4 X'506f647a6573706fc58279',parent.id,2040,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f647a6573706f6c79',_utf8mb4 X'506f647a6573706fc58279' FROM categories
        WHERE reference_key=_utf8mb4 X'706f647a6573706f6c79' AND slug=_utf8mb4 X'706f647a6573706f6c79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6472756b61726b69',_utf8mb4 X'6472756b61726b69',_utf8mb4 X'4472756b61726b69',parent.id,2050,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6472756b61726b69',_utf8mb4 X'4472756b61726b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6472756b61726b69' AND slug=_utf8mb4 X'6472756b61726b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f7a7279776b612d692d617564696f',_utf8mb4 X'726f7a7279776b612d692d617564696f',_utf8mb4 X'526f7a7279776b61206920617564696f',parent.id,2060,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f7a7279776b61206920617564696f',_utf8mb4 X'526f7a7279776b61206920617564696f' FROM categories
        WHERE reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f' AND slug=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6e736f6c65',_utf8mb4 X'6b6f6e736f6c65',_utf8mb4 X'4b6f6e736f6c65',parent.id,2070,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6e736f6c65',_utf8mb4 X'4b6f6e736f6c65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6e736f6c65' AND slug=_utf8mb4 X'6b6f6e736f6c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'677279',_utf8mb4 X'677279',_utf8mb4 X'477279',parent.id,2080,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'677279',_utf8mb4 X'477279' FROM categories
        WHERE reference_key=_utf8mb4 X'677279' AND slug=_utf8mb4 X'677279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74656c6577697a6f7279',_utf8mb4 X'74656c6577697a6f7279',_utf8mb4 X'54656c6577697a6f7279',parent.id,2090,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74656c6577697a6f7279',_utf8mb4 X'54656c6577697a6f7279' FROM categories
        WHERE reference_key=_utf8mb4 X'74656c6577697a6f7279' AND slug=_utf8mb4 X'74656c6577697a6f7279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'617564696f',_utf8mb4 X'617564696f',_utf8mb4 X'417564696f',parent.id,2100,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'617564696f',_utf8mb4 X'417564696f' FROM categories
        WHERE reference_key=_utf8mb4 X'617564696f' AND slug=_utf8mb4 X'617564696f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'736c75636861776b69',_utf8mb4 X'736c75636861776b69',_utf8mb4 X'53c58275636861776b69',parent.id,2110,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736c75636861776b69',_utf8mb4 X'53c58275636861776b69' FROM categories
        WHERE reference_key=_utf8mb4 X'736c75636861776b69' AND slug=_utf8mb4 X'736c75636861776b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726f6a656b746f7279',_utf8mb4 X'70726f6a656b746f7279',_utf8mb4 X'50726f6a656b746f7279',parent.id,2120,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f7a7279776b612d692d617564696f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726f6a656b746f7279',_utf8mb4 X'50726f6a656b746f7279' FROM categories
        WHERE reference_key=_utf8mb4 X'70726f6a656b746f7279' AND slug=_utf8mb4 X'70726f6a656b746f7279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f6272617a2d692d6e616772616e6961',_utf8mb4 X'6f6272617a2d692d6e616772616e6961',_utf8mb4 X'4f6272617a2069206e616772616e6961',parent.id,2130,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f6272617a2069206e616772616e6961',_utf8mb4 X'4f6272617a2069206e616772616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961' AND slug=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'617061726174792d666f746f6772616669637a6e65',_utf8mb4 X'617061726174792d666f746f6772616669637a6e65',_utf8mb4 X'4170617261747920666f746f6772616669637a6e65',parent.id,2140,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6170617261747920666f746f6772616669637a6e65',_utf8mb4 X'4170617261747920666f746f6772616669637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'617061726174792d666f746f6772616669637a6e65' AND slug=_utf8mb4 X'617061726174792d666f746f6772616669637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b616d657279',_utf8mb4 X'6b616d657279',_utf8mb4 X'4b616d657279',parent.id,2150,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b616d657279',_utf8mb4 X'4b616d657279' FROM categories
        WHERE reference_key=_utf8mb4 X'6b616d657279' AND slug=_utf8mb4 X'6b616d657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f6269656b74797779',_utf8mb4 X'6f6269656b74797779',_utf8mb4 X'4f6269656b74797779',parent.id,2160,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f6269656b74797779',_utf8mb4 X'4f6269656b74797779' FROM categories
        WHERE reference_key=_utf8mb4 X'6f6269656b74797779' AND slug=_utf8mb4 X'6f6269656b74797779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'737461747977792d692d6f73776965746c656e6965',_utf8mb4 X'737461747977792d692d6f73776965746c656e6965',_utf8mb4 X'537461747977792069206fc59b776965746c656e6965',parent.id,2170,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737461747977792069206f73776965746c656e6965',_utf8mb4 X'537461747977792069206fc59b776965746c656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'737461747977792d692d6f73776965746c656e6965' AND slug=_utf8mb4 X'737461747977792d692d6f73776965746c656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64726f6e792d72656b72656163796a6e65',_utf8mb4 X'64726f6e792d72656b72656163796a6e65',_utf8mb4 X'44726f6e792072656b72656163796a6e65',parent.id,2180,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6272617a2d692d6e616772616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64726f6e792072656b72656163796a6e65',_utf8mb4 X'44726f6e792072656b72656163796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'64726f6e792d72656b72656163796a6e65' AND slug=_utf8mb4 X'64726f6e792d72656b72656163796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d2d692d6c61637a6e6f7363',_utf8mb4 X'646f6d2d692d6c61637a6e6f7363',_utf8mb4 X'446f6d206920c582c485637a6e6fc59bc487',parent.id,2190,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d2069206c61637a6e6f7363',_utf8mb4 X'446f6d206920c582c485637a6e6fc59bc487' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363' AND slug=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'736d6172742d686f6d65',_utf8mb4 X'736d6172742d686f6d65',_utf8mb4 X'536d61727420686f6d65',parent.id,2200,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736d61727420686f6d65',_utf8mb4 X'536d61727420686f6d65' FROM categories
        WHERE reference_key=_utf8mb4 X'736d6172742d686f6d65' AND slug=_utf8mb4 X'736d6172742d686f6d65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616764',_utf8mb4 X'616764',_utf8mb4 X'414744',parent.id,2210,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616764',_utf8mb4 X'414744' FROM categories
        WHERE reference_key=_utf8mb4 X'616764' AND slug=_utf8mb4 X'616764';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616b6365736f7269612d656c656b74726f6e69637a6e65',_utf8mb4 X'616b6365736f7269612d656c656b74726f6e69637a6e65',_utf8mb4 X'416b6365736f72696120656c656b74726f6e69637a6e65',parent.id,2220,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616b6365736f72696120656c656b74726f6e69637a6e65',_utf8mb4 X'416b6365736f72696120656c656b74726f6e69637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'616b6365736f7269612d656c656b74726f6e69637a6e65' AND slug=_utf8mb4 X'616b6365736f7269612d656c656b74726f6e69637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75727a61647a656e69612d73696563696f7765',_utf8mb4 X'75727a61647a656e69612d73696563696f7765',_utf8mb4 X'55727ac485647a656e69612073696563696f7765',parent.id,2230,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75727a61647a656e69612073696563696f7765',_utf8mb4 X'55727ac485647a656e69612073696563696f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'75727a61647a656e69612d73696563696f7765' AND slug=_utf8mb4 X'75727a61647a656e69612d73696563696f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a79746e696b692d652d626f6f6b6f77',_utf8mb4 X'637a79746e696b692d652d626f6f6b6f77',_utf8mb4 X'437a79746e696b6920652d626f6f6bc3b377',parent.id,2240,_utf8mb4 X'6d6f6e69746f72',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f6d2d692d6c61637a6e6f7363';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a79746e696b69206520626f6f6b6f77',_utf8mb4 X'437a79746e696b6920652d626f6f6bc3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'637a79746e696b692d652d626f6f6b6f77' AND slug=_utf8mb4 X'637a79746e696b692d652d626f6f6b6f77';

UPDATE categories SET reference_key=_utf8mb4 X'6d6f6461', sort_order=2250, icon=_utf8mb4 X'746167', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6d6f6461' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f6461',_utf8mb4 X'6d6f6461',_utf8mb4 X'4d6f6461',NULL,2250,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f6461',_utf8mb4 X'4d6f6461' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f6461' AND slug=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f647a69657a2d64616d736b61',_utf8mb4 X'6f647a69657a2d64616d736b61',_utf8mb4 X'4f647a6965c5bc2064616d736b61',parent.id,2260,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f647a69657a2064616d736b61',_utf8mb4 X'4f647a6965c5bc2064616d736b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6f647a69657a2d64616d736b61' AND slug=_utf8mb4 X'6f647a69657a2d64616d736b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73756b69656e6b69',_utf8mb4 X'73756b69656e6b69',_utf8mb4 X'53756b69656e6b69',parent.id,2270,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d64616d736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73756b69656e6b69',_utf8mb4 X'53756b69656e6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'73756b69656e6b69' AND slug=_utf8mb4 X'73756b69656e6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64616d736b69652d706c61737a637a652d692d6b7572746b69',_utf8mb4 X'64616d736b69652d706c61737a637a652d692d6b7572746b69',_utf8mb4 X'44616d736b69652070c58261737a637a652069206b7572746b69',parent.id,2280,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d64616d736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64616d736b696520706c61737a637a652069206b7572746b69',_utf8mb4 X'44616d736b69652070c58261737a637a652069206b7572746b69' FROM categories
        WHERE reference_key=_utf8mb4 X'64616d736b69652d706c61737a637a652d692d6b7572746b69' AND slug=_utf8mb4 X'64616d736b69652d706c61737a637a652d692d6b7572746b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f646e696365',_utf8mb4 X'73706f646e696365',_utf8mb4 X'5370c3b3646e696365',parent.id,2290,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d64616d736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f646e696365',_utf8mb4 X'5370c3b3646e696365' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f646e696365' AND slug=_utf8mb4 X'73706f646e696365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'64616d736b69652d737765747279',_utf8mb4 X'64616d736b69652d737765747279',_utf8mb4 X'44616d736b696520737765747279',parent.id,2300,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d64616d736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'64616d736b696520737765747279',_utf8mb4 X'44616d736b696520737765747279' FROM categories
        WHERE reference_key=_utf8mb4 X'64616d736b69652d737765747279' AND slug=_utf8mb4 X'64616d736b69652d737765747279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f647a69657a2d6d65736b61',_utf8mb4 X'6f647a69657a2d6d65736b61',_utf8mb4 X'4f647a6965c5bc206dc499736b61',parent.id,2310,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f647a69657a206d65736b61',_utf8mb4 X'4f647a6965c5bc206dc499736b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6f647a69657a2d6d65736b61' AND slug=_utf8mb4 X'6f647a69657a2d6d65736b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f737a756c652d6d65736b6965',_utf8mb4 X'6b6f737a756c652d6d65736b6965',_utf8mb4 X'4b6f737a756c65206dc499736b6965',parent.id,2320,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d6d65736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f737a756c65206d65736b6965',_utf8mb4 X'4b6f737a756c65206dc499736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f737a756c652d6d65736b6965' AND slug=_utf8mb4 X'6b6f737a756c652d6d65736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6761726e6974757279',_utf8mb4 X'6761726e6974757279',_utf8mb4 X'4761726e6974757279',parent.id,2330,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d6d65736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6761726e6974757279',_utf8mb4 X'4761726e6974757279' FROM categories
        WHERE reference_key=_utf8mb4 X'6761726e6974757279' AND slug=_utf8mb4 X'6761726e6974757279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65736b69652d706c61737a637a652d692d6b7572746b69',_utf8mb4 X'6d65736b69652d706c61737a637a652d692d6b7572746b69',_utf8mb4 X'4dc499736b69652070c58261737a637a652069206b7572746b69',parent.id,2340,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d6d65736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65736b696520706c61737a637a652069206b7572746b69',_utf8mb4 X'4dc499736b69652070c58261737a637a652069206b7572746b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65736b69652d706c61737a637a652d692d6b7572746b69' AND slug=_utf8mb4 X'6d65736b69652d706c61737a637a652d692d6b7572746b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65736b69652d737765747279',_utf8mb4 X'6d65736b69652d737765747279',_utf8mb4 X'4dc499736b696520737765747279',parent.id,2350,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f647a69657a2d6d65736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65736b696520737765747279',_utf8mb4 X'4dc499736b696520737765747279' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65736b69652d737765747279' AND slug=_utf8mb4 X'6d65736b69652d737765747279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62757769652d692d646f6461746b69',_utf8mb4 X'6f62757769652d692d646f6461746b69',_utf8mb4 X'4f6275776965206920646f6461746b69',parent.id,2360,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f6275776965206920646f6461746b69',_utf8mb4 X'4f6275776965206920646f6461746b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69' AND slug=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62757769652d636f647a69656e6e65',_utf8mb4 X'6f62757769652d636f647a69656e6e65',_utf8mb4 X'4f627577696520636f647a69656e6e65',parent.id,2370,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f627577696520636f647a69656e6e65',_utf8mb4 X'4f627577696520636f647a69656e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62757769652d636f647a69656e6e65' AND slug=_utf8mb4 X'6f62757769652d636f647a69656e6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62757769652d73706f72746f7765',_utf8mb4 X'6f62757769652d73706f72746f7765',_utf8mb4 X'4f62757769652073706f72746f7765',parent.id,2380,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f62757769652073706f72746f7765',_utf8mb4 X'4f62757769652073706f72746f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62757769652d73706f72746f7765' AND slug=_utf8mb4 X'6f62757769652d73706f72746f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'746f7265626b69',_utf8mb4 X'746f7265626b69',_utf8mb4 X'546f7265626b69',parent.id,2390,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'746f7265626b69',_utf8mb4 X'546f7265626b69' FROM categories
        WHERE reference_key=_utf8mb4 X'746f7265626b69' AND slug=_utf8mb4 X'746f7265626b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7061736b692d692d706f727466656c65',_utf8mb4 X'7061736b692d692d706f727466656c65',_utf8mb4 X'5061736b69206920706f727466656c65',parent.id,2400,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7061736b69206920706f727466656c65',_utf8mb4 X'5061736b69206920706f727466656c65' FROM categories
        WHERE reference_key=_utf8mb4 X'7061736b692d692d706f727466656c65' AND slug=_utf8mb4 X'7061736b692d692d706f727466656c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'62697a757465726961',_utf8mb4 X'62697a757465726961',_utf8mb4 X'4269c5bc757465726961',parent.id,2410,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'62697a757465726961',_utf8mb4 X'4269c5bc757465726961' FROM categories
        WHERE reference_key=_utf8mb4 X'62697a757465726961' AND slug=_utf8mb4 X'62697a757465726961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a656761726b69',_utf8mb4 X'7a656761726b69',_utf8mb4 X'5a656761726b69',parent.id,2420,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a656761726b69',_utf8mb4 X'5a656761726b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7a656761726b69' AND slug=_utf8mb4 X'7a656761726b69';

UPDATE categories SET reference_key=_utf8mb4 X'646c612d647a69656369', sort_order=2430, icon=_utf8mb4 X'67726964', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'646c612d647a69656369' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646c612d647a69656369',_utf8mb4 X'646c612d647a69656369',_utf8mb4 X'446c6120647a69656369',NULL,2430,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646c6120647a69656369',_utf8mb4 X'446c6120647a69656369' FROM categories
        WHERE reference_key=_utf8mb4 X'646c612d647a69656369' AND slug=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965',_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965',_utf8mb4 X'4f7069656b612069207779706f7361c5bc656e6965',parent.id,2440,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b612069207779706f73617a656e6965',_utf8mb4 X'4f7069656b612069207779706f7361c5bc656e6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965' AND slug=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776f7a6b692d647a69656369656365',_utf8mb4 X'776f7a6b692d647a69656369656365',_utf8mb4 X'57c3b37a6b6920647a69656369c4996365',parent.id,2450,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776f7a6b6920647a69656369656365',_utf8mb4 X'57c3b37a6b6920647a69656369c4996365' FROM categories
        WHERE reference_key=_utf8mb4 X'776f7a6b692d647a69656369656365' AND slug=_utf8mb4 X'776f7a6b692d647a69656369656365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6f7a65637a6b61',_utf8mb4 X'6c6f7a65637a6b61',_utf8mb4 X'c581c3b3c5bc65637a6b61',parent.id,2460,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c6f7a65637a6b61',_utf8mb4 X'c581c3b3c5bc65637a6b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6f7a65637a6b61' AND slug=_utf8mb4 X'6c6f7a65637a6b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765',_utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765',_utf8mb4 X'466f74656c696b692073616d6f63686f646f7765',parent.id,2470,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'666f74656c696b692073616d6f63686f646f7765',_utf8mb4 X'466f74656c696b692073616d6f63686f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765' AND slug=_utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b727a6573656c6b612d646f2d6b61726d69656e6961',_utf8mb4 X'6b727a6573656c6b612d646f2d6b61726d69656e6961',_utf8mb4 X'4b727a657365c5826b6120646f206b61726d69656e6961',parent.id,2480,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b727a6573656c6b6120646f206b61726d69656e6961',_utf8mb4 X'4b727a657365c5826b6120646f206b61726d69656e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6b727a6573656c6b612d646f2d6b61726d69656e6961' AND slug=_utf8mb4 X'6b727a6573656c6b612d646f2d6b61726d69656e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6f7369646c61',_utf8mb4 X'6e6f7369646c61',_utf8mb4 X'4e6f736964c58261',parent.id,2490,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e6f7369646c61',_utf8mb4 X'4e6f736964c58261' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6f7369646c61' AND slug=_utf8mb4 X'6e6f7369646c61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'756272616e69612d647a69656369656365',_utf8mb4 X'756272616e69612d647a69656369656365',_utf8mb4 X'556272616e696120647a69656369c4996365',parent.id,2500,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'756272616e696120647a69656369656365',_utf8mb4 X'556272616e696120647a69656369c4996365' FROM categories
        WHERE reference_key=_utf8mb4 X'756272616e69612d647a69656369656365' AND slug=_utf8mb4 X'756272616e69612d647a69656369656365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f647a69657a2d6e69656d6f776c656361',_utf8mb4 X'6f647a69657a2d6e69656d6f776c656361',_utf8mb4 X'4f647a6965c5bc206e69656d6f776cc4996361',parent.id,2510,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'756272616e69612d647a69656369656365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f647a69657a206e69656d6f776c656361',_utf8mb4 X'4f647a6965c5bc206e69656d6f776cc4996361' FROM categories
        WHERE reference_key=_utf8mb4 X'6f647a69657a2d6e69656d6f776c656361' AND slug=_utf8mb4 X'6f647a69657a2d6e69656d6f776c656361';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f647a69657a2d737a6b6f6c6e61',_utf8mb4 X'6f647a69657a2d737a6b6f6c6e61',_utf8mb4 X'4f647a6965c5bc20737a6b6f6c6e61',parent.id,2520,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'756272616e69612d647a69656369656365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f647a69657a20737a6b6f6c6e61',_utf8mb4 X'4f647a6965c5bc20737a6b6f6c6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'6f647a69657a2d737a6b6f6c6e61' AND slug=_utf8mb4 X'6f647a69657a2d737a6b6f6c6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f62757769652d647a69656369656365',_utf8mb4 X'6f62757769652d647a69656369656365',_utf8mb4 X'4f627577696520647a69656369c4996365',parent.id,2530,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'756272616e69612d647a69656369656365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f627577696520647a69656369656365',_utf8mb4 X'4f627577696520647a69656369c4996365' FROM categories
        WHERE reference_key=_utf8mb4 X'6f62757769652d647a69656369656365' AND slug=_utf8mb4 X'6f62757769652d647a69656369656365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f647a69657a2d7a696d6f77612d647a69656369656361',_utf8mb4 X'6f647a69657a2d7a696d6f77612d647a69656369656361',_utf8mb4 X'4f647a6965c5bc207a696d6f776120647a69656369c4996361',parent.id,2540,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'756272616e69612d647a69656369656365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f647a69657a207a696d6f776120647a69656369656361',_utf8mb4 X'4f647a6965c5bc207a696d6f776120647a69656369c4996361' FROM categories
        WHERE reference_key=_utf8mb4 X'6f647a69657a2d7a696d6f77612d647a69656369656361' AND slug=_utf8mb4 X'6f647a69657a2d7a696d6f77612d647a69656369656361';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a61626177612d692d6e61756b61',_utf8mb4 X'7a61626177612d692d6e61756b61',_utf8mb4 X'5a61626177612069206e61756b61',parent.id,2550,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a61626177612069206e61756b61',_utf8mb4 X'5a61626177612069206e61756b61' FROM categories
        WHERE reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61' AND slug=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a616261776b692d6564756b6163796a6e65',_utf8mb4 X'7a616261776b692d6564756b6163796a6e65',_utf8mb4 X'5a616261776b69206564756b6163796a6e65',parent.id,2560,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a616261776b69206564756b6163796a6e65',_utf8mb4 X'5a616261776b69206564756b6163796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7a616261776b692d6564756b6163796a6e65' AND slug=_utf8mb4 X'7a616261776b692d6564756b6163796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6c6f636b69',_utf8mb4 X'6b6c6f636b69',_utf8mb4 X'4b6c6f636b69',parent.id,2570,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6c6f636b69',_utf8mb4 X'4b6c6f636b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6c6f636b69' AND slug=_utf8mb4 X'6b6c6f636b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f776572792d647a69656369656365',_utf8mb4 X'726f776572792d647a69656369656365',_utf8mb4 X'526f7765727920647a69656369c4996365',parent.id,2580,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f7765727920647a69656369656365',_utf8mb4 X'526f7765727920647a69656369c4996365' FROM categories
        WHERE reference_key=_utf8mb4 X'726f776572792d647a69656369656365' AND slug=_utf8mb4 X'726f776572792d647a69656369656365';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b7369617a6b692d646c612d647a69656369',_utf8mb4 X'6b7369617a6b692d646c612d647a69656369',_utf8mb4 X'4b7369c485c5bc6b6920646c6120647a69656369',parent.id,2590,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b7369617a6b6920646c6120647a69656369',_utf8mb4 X'4b7369c485c5bc6b6920646c6120647a69656369' FROM categories
        WHERE reference_key=_utf8mb4 X'6b7369617a6b692d646c612d647a69656369' AND slug=_utf8mb4 X'6b7369617a6b692d646c612d647a69656369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6772792d646c612d647a69656369',_utf8mb4 X'6772792d646c612d647a69656369',_utf8mb4 X'47727920646c6120647a69656369',parent.id,2600,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a61626177612d692d6e61756b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'67727920646c6120647a69656369',_utf8mb4 X'47727920646c6120647a69656369' FROM categories
        WHERE reference_key=_utf8mb4 X'6772792d646c612d647a69656369' AND slug=_utf8mb4 X'6772792d646c612d647a69656369';

UPDATE categories SET reference_key=_utf8mb4 X'73706f72742d692d686f626279', sort_order=2610, icon=_utf8mb4 X'73746172', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'73706f72742d692d686f626279' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f72742d692d686f626279',_utf8mb4 X'73706f72742d692d686f626279',_utf8mb4 X'53706f7274206920686f626279',NULL,2610,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f7274206920686f626279',_utf8mb4 X'53706f7274206920686f626279' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f72742d692d686f626279' AND slug=_utf8mb4 X'73706f72742d692d686f626279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f77657279',_utf8mb4 X'726f77657279',_utf8mb4 X'526f77657279',parent.id,2620,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d686f626279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f77657279',_utf8mb4 X'526f77657279' FROM categories
        WHERE reference_key=_utf8mb4 X'726f77657279' AND slug=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f776572792d6d69656a736b6965',_utf8mb4 X'726f776572792d6d69656a736b6965',_utf8mb4 X'526f77657279206d69656a736b6965',parent.id,2630,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f77657279206d69656a736b6965',_utf8mb4 X'526f77657279206d69656a736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'726f776572792d6d69656a736b6965' AND slug=_utf8mb4 X'726f776572792d6d69656a736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f776572792d676f72736b6965',_utf8mb4 X'726f776572792d676f72736b6965',_utf8mb4 X'526f776572792067c3b372736b6965',parent.id,2640,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f7765727920676f72736b6965',_utf8mb4 X'526f776572792067c3b372736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'726f776572792d676f72736b6965' AND slug=_utf8mb4 X'726f776572792d676f72736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f776572792d737a6f736f7765',_utf8mb4 X'726f776572792d737a6f736f7765',_utf8mb4 X'526f7765727920737a6f736f7765',parent.id,2650,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f7765727920737a6f736f7765',_utf8mb4 X'526f7765727920737a6f736f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'726f776572792d737a6f736f7765' AND slug=_utf8mb4 X'726f776572792d737a6f736f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f776572792d656c656b747279637a6e65',_utf8mb4 X'726f776572792d656c656b747279637a6e65',_utf8mb4 X'526f7765727920656c656b747279637a6e65',parent.id,2660,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f7765727920656c656b747279637a6e65',_utf8mb4 X'526f7765727920656c656b747279637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'726f776572792d656c656b747279637a6e65' AND slug=_utf8mb4 X'726f776572792d656c656b747279637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a657363692d726f7765726f7765',_utf8mb4 X'637a657363692d726f7765726f7765',_utf8mb4 X'437ac499c59b636920726f7765726f7765',parent.id,2670,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a6573636920726f7765726f7765',_utf8mb4 X'437ac499c59b636920726f7765726f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'637a657363692d726f7765726f7765' AND slug=_utf8mb4 X'637a657363692d726f7765726f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f72742d692d72756368',_utf8mb4 X'73706f72742d692d72756368',_utf8mb4 X'53706f727420692072756368',parent.id,2680,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d686f626279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f727420692072756368',_utf8mb4 X'53706f727420692072756368' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f72742d692d72756368' AND slug=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6669746e657373',_utf8mb4 X'6669746e657373',_utf8mb4 X'4669746e657373',parent.id,2690,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6669746e657373',_utf8mb4 X'4669746e657373' FROM categories
        WHERE reference_key=_utf8mb4 X'6669746e657373' AND slug=_utf8mb4 X'6669746e657373';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f7274792d7a6573706f6c6f7765',_utf8mb4 X'73706f7274792d7a6573706f6c6f7765',_utf8mb4 X'53706f727479207a6573706fc5826f7765',parent.id,2700,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f727479207a6573706f6c6f7765',_utf8mb4 X'53706f727479207a6573706fc5826f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f7274792d7a6573706f6c6f7765' AND slug=_utf8mb4 X'73706f7274792d7a6573706f6c6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f7274792d7a696d6f7765',_utf8mb4 X'73706f7274792d7a696d6f7765',_utf8mb4 X'53706f727479207a696d6f7765',parent.id,2710,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f727479207a696d6f7765',_utf8mb4 X'53706f727479207a696d6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f7274792d7a696d6f7765' AND slug=_utf8mb4 X'73706f7274792d7a696d6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f7274792d776f646e65',_utf8mb4 X'73706f7274792d776f646e65',_utf8mb4 X'53706f72747920776f646e65',parent.id,2720,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f72747920776f646e65',_utf8mb4 X'53706f72747920776f646e65' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f7274792d776f646e65' AND slug=_utf8mb4 X'73706f7274792d776f646e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f7274792d72616b6965746f7765',_utf8mb4 X'73706f7274792d72616b6965746f7765',_utf8mb4 X'53706f7274792072616b6965746f7765',parent.id,2730,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d72756368';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f7274792072616b6965746f7765',_utf8mb4 X'53706f7274792072616b6965746f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f7274792d72616b6965746f7765' AND slug=_utf8mb4 X'73706f7274792d72616b6965746f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'686f6262792d692d6f7574646f6f72',_utf8mb4 X'686f6262792d692d6f7574646f6f72',_utf8mb4 X'486f6262792069206f7574646f6f72',parent.id,2740,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'73706f72742d692d686f626279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'686f6262792069206f7574646f6f72',_utf8mb4 X'486f6262792069206f7574646f6f72' FROM categories
        WHERE reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72' AND slug=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b656d70696e67',_utf8mb4 X'6b656d70696e67',_utf8mb4 X'4b656d70696e67',parent.id,2750,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b656d70696e67',_utf8mb4 X'4b656d70696e67' FROM categories
        WHERE reference_key=_utf8mb4 X'6b656d70696e67' AND slug=_utf8mb4 X'6b656d70696e67';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7765646b61727374776f',_utf8mb4 X'7765646b61727374776f',_utf8mb4 X'57c499646b61727374776f',parent.id,2760,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7765646b61727374776f',_utf8mb4 X'57c499646b61727374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'7765646b61727374776f' AND slug=_utf8mb4 X'7765646b61727374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f64656c61727374776f',_utf8mb4 X'6d6f64656c61727374776f',_utf8mb4 X'4d6f64656c61727374776f',parent.id,2770,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f64656c61727374776f',_utf8mb4 X'4d6f64656c61727374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f64656c61727374776f' AND slug=_utf8mb4 X'6d6f64656c61727374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616c61727374776f2d692d727973756e656b',_utf8mb4 X'6d616c61727374776f2d692d727973756e656b',_utf8mb4 X'4d616c61727374776f206920727973756e656b',parent.id,2780,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616c61727374776f206920727973756e656b',_utf8mb4 X'4d616c61727374776f206920727973756e656b' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616c61727374776f2d692d727973756e656b' AND slug=_utf8mb4 X'6d616c61727374776f2d692d727973756e656b';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d74757279737479637a6e79',_utf8mb4 X'7370727a65742d74757279737479637a6e79',_utf8mb4 X'5370727ac499742074757279737479637a6e79',parent.id,2790,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'686f6262792d692d6f7574646f6f72';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a65742074757279737479637a6e79',_utf8mb4 X'5370727ac499742074757279737479637a6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d74757279737479637a6e79' AND slug=_utf8mb4 X'7370727a65742d74757279737479637a6e79';

UPDATE categories SET reference_key=_utf8mb4 X'7a776965727a657461', sort_order=2800, icon=_utf8mb4 X'6865617274', ad_policy=_utf8mb4 X'72657374726963746564'
                WHERE slug=_utf8mb4 X'7a776965727a657461' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a776965727a657461',_utf8mb4 X'7a776965727a657461',_utf8mb4 X'5a776965727ac4997461',NULL,2800,_utf8mb4 X'6865617274',_utf8mb4 X'72657374726963746564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a776965727a657461',_utf8mb4 X'5a776965727ac4997461' FROM categories
        WHERE reference_key=_utf8mb4 X'7a776965727a657461' AND slug=_utf8mb4 X'7a776965727a657461';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174',_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174',_utf8mb4 X'416b6365736f72696120646c61207a776965727ac48574',parent.id,2810,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a776965727a657461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616b6365736f72696120646c61207a776965727a6174',_utf8mb4 X'416b6365736f72696120646c61207a776965727ac48574' FROM categories
        WHERE reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174' AND slug=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c65676f7769736b61',_utf8mb4 X'6c65676f7769736b61',_utf8mb4 X'4c65676f7769736b61',parent.id,2820,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c65676f7769736b61',_utf8mb4 X'4c65676f7769736b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6c65676f7769736b61' AND slug=_utf8mb4 X'6c65676f7769736b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f7274657279',_utf8mb4 X'7472616e73706f7274657279',_utf8mb4 X'5472616e73706f7274657279',parent.id,2830,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f7274657279',_utf8mb4 X'5472616e73706f7274657279' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f7274657279' AND slug=_utf8mb4 X'7472616e73706f7274657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'736d79637a652d692d737a656c6b69',_utf8mb4 X'736d79637a652d692d737a656c6b69',_utf8mb4 X'536d79637a65206920737a656c6b69',parent.id,2840,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736d79637a65206920737a656c6b69',_utf8mb4 X'536d79637a65206920737a656c6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'736d79637a652d692d737a656c6b69' AND slug=_utf8mb4 X'736d79637a652d692d737a656c6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6c61746b692d692d776f6c69657279',_utf8mb4 X'6b6c61746b692d692d776f6c69657279',_utf8mb4 X'4b6c61746b69206920776f6c69657279',parent.id,2850,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6c61746b69206920776f6c69657279',_utf8mb4 X'4b6c61746b69206920776f6c69657279' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6c61746b692d692d776f6c69657279' AND slug=_utf8mb4 X'6b6c61746b692d692d776f6c69657279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616b7761726961',_utf8mb4 X'616b7761726961',_utf8mb4 X'416b7761726961',parent.id,2860,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616b6365736f7269612d646c612d7a776965727a6174';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616b7761726961',_utf8mb4 X'416b7761726961' FROM categories
        WHERE reference_key=_utf8mb4 X'616b7761726961' AND slug=_utf8mb4 X'616b7761726961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69',_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69',_utf8mb4 X'4f7069656b61206e6164207a776965727ac49974616d69',parent.id,2870,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a776965727a657461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f7069656b61206e6164207a776965727a6574616d69',_utf8mb4 X'4f7069656b61206e6164207a776965727ac49974616d69' FROM categories
        WHERE reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69' AND slug=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'686f74656c652d646c612d7a776965727a6174',_utf8mb4 X'686f74656c652d646c612d7a776965727a6174',_utf8mb4 X'486f74656c6520646c61207a776965727ac48574',parent.id,2880,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'686f74656c6520646c61207a776965727a6174',_utf8mb4 X'486f74656c6520646c61207a776965727ac48574' FROM categories
        WHERE reference_key=_utf8mb4 X'686f74656c652d646c612d7a776965727a6174' AND slug=_utf8mb4 X'686f74656c652d646c612d7a776965727a6174';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'777970726f7761647a616e69652d70736f77',_utf8mb4 X'777970726f7761647a616e69652d70736f77',_utf8mb4 X'577970726f7761647a616e6965207073c3b377',parent.id,2890,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'777970726f7761647a616e69652070736f77',_utf8mb4 X'577970726f7761647a616e6965207073c3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'777970726f7761647a616e69652d70736f77' AND slug=_utf8mb4 X'777970726f7761647a616e69652d70736f77';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7069656c65676e61636a612d7a776965727a6174',_utf8mb4 X'7069656c65676e61636a612d7a776965727a6174',_utf8mb4 X'5069656cc499676e61636a61207a776965727ac48574',parent.id,2900,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7069656c65676e61636a61207a776965727a6174',_utf8mb4 X'5069656cc499676e61636a61207a776965727ac48574' FROM categories
        WHERE reference_key=_utf8mb4 X'7069656c65676e61636a612d7a776965727a6174' AND slug=_utf8mb4 X'7069656c65676e61636a612d7a776965727a6174';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'737a6b6f6c656e69652d70736f77',_utf8mb4 X'737a6b6f6c656e69652d70736f77',_utf8mb4 X'537a6b6f6c656e6965207073c3b377',parent.id,2910,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737a6b6f6c656e69652070736f77',_utf8mb4 X'537a6b6f6c656e6965207073c3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'737a6b6f6c656e69652d70736f77' AND slug=_utf8mb4 X'737a6b6f6c656e69652d70736f77';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'61646f70636a65',_utf8mb4 X'61646f70636a65',_utf8mb4 X'41646f70636a65',parent.id,2920,_utf8mb4 X'6865617274',_utf8mb4 X'72657374726963746564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a776965727a657461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'61646f70636a65',_utf8mb4 X'41646f70636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'61646f70636a65' AND slug=_utf8mb4 X'61646f70636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7073792d646f2d61646f70636a69',_utf8mb4 X'7073792d646f2d61646f70636a69',_utf8mb4 X'50737920646f2061646f70636a69',parent.id,2930,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'61646f70636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70737920646f2061646f70636a69',_utf8mb4 X'50737920646f2061646f70636a69' FROM categories
        WHERE reference_key=_utf8mb4 X'7073792d646f2d61646f70636a69' AND slug=_utf8mb4 X'7073792d646f2d61646f70636a69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f74792d646f2d61646f70636a69',_utf8mb4 X'6b6f74792d646f2d61646f70636a69',_utf8mb4 X'4b6f747920646f2061646f70636a69',parent.id,2940,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'61646f70636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f747920646f2061646f70636a69',_utf8mb4 X'4b6f747920646f2061646f70636a69' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f74792d646f2d61646f70636a69' AND slug=_utf8mb4 X'6b6f74792d646f2d61646f70636a69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616c652d7a776965727a6574612d646f2d61646f70636a69',_utf8mb4 X'6d616c652d7a776965727a6574612d646f2d61646f70636a69',_utf8mb4 X'4d61c58265207a776965727ac499746120646f2061646f70636a69',parent.id,2950,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'61646f70636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616c65207a776965727a65746120646f2061646f70636a69',_utf8mb4 X'4d61c58265207a776965727ac499746120646f2061646f70636a69' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616c652d7a776965727a6574612d646f2d61646f70636a69' AND slug=_utf8mb4 X'6d616c652d7a776965727a6574612d646f2d61646f70636a69';

UPDATE categories SET reference_key=_utf8mb4 X'6564756b61636a61', sort_order=2960, icon=_utf8mb4 X'67726964', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6564756b61636a61' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6564756b61636a61',_utf8mb4 X'6564756b61636a61',_utf8mb4 X'4564756b61636a61',NULL,2960,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6564756b61636a61',_utf8mb4 X'4564756b61636a61' FROM categories
        WHERE reference_key=_utf8mb4 X'6564756b61636a61' AND slug=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f726570657479636a65',_utf8mb4 X'6b6f726570657479636a65',_utf8mb4 X'4b6f726570657479636a65',parent.id,2970,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f726570657479636a65',_utf8mb4 X'4b6f726570657479636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f726570657479636a65' AND slug=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6174656d6174796b61',_utf8mb4 X'6d6174656d6174796b61',_utf8mb4 X'4d6174656d6174796b61',parent.id,2980,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6174656d6174796b61',_utf8mb4 X'4d6174656d6174796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6174656d6174796b61' AND slug=_utf8mb4 X'6d6174656d6174796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66697a796b61',_utf8mb4 X'66697a796b61',_utf8mb4 X'46697a796b61',parent.id,2990,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66697a796b61',_utf8mb4 X'46697a796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'66697a796b61' AND slug=_utf8mb4 X'66697a796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6368656d6961',_utf8mb4 X'6368656d6961',_utf8mb4 X'4368656d6961',parent.id,3000,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6368656d6961',_utf8mb4 X'4368656d6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6368656d6961' AND slug=_utf8mb4 X'6368656d6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6a657a796b2d706f6c736b69',_utf8mb4 X'6a657a796b2d706f6c736b69',_utf8mb4 X'4ac4997a796b20706f6c736b69',parent.id,3010,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6a657a796b20706f6c736b69',_utf8mb4 X'4ac4997a796b20706f6c736b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6a657a796b2d706f6c736b69' AND slug=_utf8mb4 X'6a657a796b2d706f6c736b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a79676f746f77616e69652d646f2d6d6174757279',_utf8mb4 X'70727a79676f746f77616e69652d646f2d6d6174757279',_utf8mb4 X'50727a79676f746f77616e696520646f206d6174757279',parent.id,3020,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a79676f746f77616e696520646f206d6174757279',_utf8mb4 X'50727a79676f746f77616e696520646f206d6174757279' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a79676f746f77616e69652d646f2d6d6174757279' AND slug=_utf8mb4 X'70727a79676f746f77616e69652d646f2d6d6174757279';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6a657a796b69',_utf8mb4 X'6a657a796b69',_utf8mb4 X'4ac4997a796b69',parent.id,3030,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6a657a796b69',_utf8mb4 X'4ac4997a796b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6a657a796b69' AND slug=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616e6769656c736b69',_utf8mb4 X'616e6769656c736b69',_utf8mb4 X'416e6769656c736b69',parent.id,3040,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616e6769656c736b69',_utf8mb4 X'416e6769656c736b69' FROM categories
        WHERE reference_key=_utf8mb4 X'616e6769656c736b69' AND slug=_utf8mb4 X'616e6769656c736b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e69656d6965636b69',_utf8mb4 X'6e69656d6965636b69',_utf8mb4 X'4e69656d6965636b69',parent.id,3050,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e69656d6965636b69',_utf8mb4 X'4e69656d6965636b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6e69656d6965636b69' AND slug=_utf8mb4 X'6e69656d6965636b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6869737a70616e736b69',_utf8mb4 X'6869737a70616e736b69',_utf8mb4 X'4869737a7061c584736b69',parent.id,3060,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6869737a70616e736b69',_utf8mb4 X'4869737a7061c584736b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6869737a70616e736b69' AND slug=_utf8mb4 X'6869737a70616e736b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6672616e6375736b69',_utf8mb4 X'6672616e6375736b69',_utf8mb4 X'4672616e6375736b69',parent.id,3070,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6672616e6375736b69',_utf8mb4 X'4672616e6375736b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6672616e6375736b69' AND slug=_utf8mb4 X'6672616e6375736b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6c736b692d646c612d6375647a6f7a69656d636f77',_utf8mb4 X'706f6c736b692d646c612d6375647a6f7a69656d636f77',_utf8mb4 X'506f6c736b6920646c61206375647a6f7a69656d63c3b377',parent.id,3080,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6c736b6920646c61206375647a6f7a69656d636f77',_utf8mb4 X'506f6c736b6920646c61206375647a6f7a69656d63c3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6c736b692d646c612d6375647a6f7a69656d636f77' AND slug=_utf8mb4 X'706f6c736b692d646c612d6375647a6f7a69656d636f77';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b757273792d692d6d6174657269616c79',_utf8mb4 X'6b757273792d692d6d6174657269616c79',_utf8mb4 X'4b757273792069206d617465726961c58279',parent.id,3090,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b757273792069206d6174657269616c79',_utf8mb4 X'4b757273792069206d617465726961c58279' FROM categories
        WHERE reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79' AND slug=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b757273792d637966726f7765',_utf8mb4 X'6b757273792d637966726f7765',_utf8mb4 X'4b7572737920637966726f7765',parent.id,3100,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b7572737920637966726f7765',_utf8mb4 X'4b7572737920637966726f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6b757273792d637966726f7765' AND slug=_utf8mb4 X'6b757273792d637966726f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b757273792d7a61776f646f7765',_utf8mb4 X'6b757273792d7a61776f646f7765',_utf8mb4 X'4b75727379207a61776f646f7765',parent.id,3110,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b75727379207a61776f646f7765',_utf8mb4 X'4b75727379207a61776f646f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6b757273792d7a61776f646f7765' AND slug=_utf8mb4 X'6b757273792d7a61776f646f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b757273792d61727479737479637a6e65',_utf8mb4 X'6b757273792d61727479737479637a6e65',_utf8mb4 X'4b757273792061727479737479637a6e65',parent.id,3120,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b757273792061727479737479637a6e65',_utf8mb4 X'4b757273792061727479737479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b757273792d61727479737479637a6e65' AND slug=_utf8mb4 X'6b757273792d61727479737479637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6d6f63652d6e61756b6f7765',_utf8mb4 X'706f6d6f63652d6e61756b6f7765',_utf8mb4 X'506f6d6f6365206e61756b6f7765',parent.id,3130,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6d6f6365206e61756b6f7765',_utf8mb4 X'506f6d6f6365206e61756b6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6d6f63652d6e61756b6f7765' AND slug=_utf8mb4 X'706f6d6f63652d6e61756b6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6174657269616c792d65677a616d696e6163796a6e65',_utf8mb4 X'6d6174657269616c792d65677a616d696e6163796a6e65',_utf8mb4 X'4d617465726961c582792065677a616d696e6163796a6e65',parent.id,3140,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b757273792d692d6d6174657269616c79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6174657269616c792065677a616d696e6163796a6e65',_utf8mb4 X'4d617465726961c582792065677a616d696e6163796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6174657269616c792d65677a616d696e6163796a6e65' AND slug=_utf8mb4 X'6d6174657269616c792d65677a616d696e6163796a6e65';

UPDATE categories SET reference_key=_utf8mb4 X'7a64726f7769652d692d75726f6461', sort_order=3150, icon=_utf8mb4 X'6865617274', ad_policy=_utf8mb4 X'72657374726963746564'
                WHERE slug=_utf8mb4 X'7a64726f7769652d692d75726f6461' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a64726f7769652d692d75726f6461',_utf8mb4 X'7a64726f7769652d692d75726f6461',_utf8mb4 X'5a64726f77696520692075726f6461',NULL,3150,_utf8mb4 X'6865617274',_utf8mb4 X'72657374726963746564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a64726f77696520692075726f6461',_utf8mb4 X'5a64726f77696520692075726f6461' FROM categories
        WHERE reference_key=_utf8mb4 X'7a64726f7769652d692d75726f6461' AND slug=_utf8mb4 X'7a64726f7769652d692d75726f6461';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75726f6461',_utf8mb4 X'75726f6461',_utf8mb4 X'55726f6461',parent.id,3160,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a64726f7769652d692d75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75726f6461',_utf8mb4 X'55726f6461' FROM categories
        WHERE reference_key=_utf8mb4 X'75726f6461' AND slug=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6672797a6a65727374776f',_utf8mb4 X'6672797a6a65727374776f',_utf8mb4 X'4672797a6a65727374776f',parent.id,3170,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6672797a6a65727374776f',_utf8mb4 X'4672797a6a65727374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'6672797a6a65727374776f' AND slug=_utf8mb4 X'6672797a6a65727374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f736d6574796b61',_utf8mb4 X'6b6f736d6574796b61',_utf8mb4 X'4b6f736d6574796b61',parent.id,3180,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f736d6574796b61',_utf8mb4 X'4b6f736d6574796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f736d6574796b61' AND slug=_utf8mb4 X'6b6f736d6574796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616e69637572652d692d7065646963757265',_utf8mb4 X'6d616e69637572652d692d7065646963757265',_utf8mb4 X'4d616e69637572652069207065646963757265',parent.id,3190,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616e69637572652069207065646963757265',_utf8mb4 X'4d616e69637572652069207065646963757265' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616e69637572652d692d7065646963757265' AND slug=_utf8mb4 X'6d616e69637572652d692d7065646963757265';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616b696a617a',_utf8mb4 X'6d616b696a617a',_utf8mb4 X'4d616b696a61c5bc',parent.id,3200,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616b696a617a',_utf8mb4 X'4d616b696a61c5bc' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616b696a617a' AND slug=_utf8mb4 X'6d616b696a617a';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7069656c65676e61636a612d627277692d692d727a6573',_utf8mb4 X'7069656c65676e61636a612d627277692d692d727a6573',_utf8mb4 X'5069656cc499676e61636a612062727769206920727ac49973',parent.id,3210,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7069656c65676e61636a612062727769206920727a6573',_utf8mb4 X'5069656cc499676e61636a612062727769206920727ac49973' FROM categories
        WHERE reference_key=_utf8mb4 X'7069656c65676e61636a612d627277692d692d727a6573' AND slug=_utf8mb4 X'7069656c65676e61636a612d627277692d692d727a6573';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'727563682d692d646f62726f7374616e',_utf8mb4 X'727563682d692d646f62726f7374616e',_utf8mb4 X'52756368206920646f62726f7374616e',parent.id,3220,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a64726f7769652d692d75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'72756368206920646f62726f7374616e',_utf8mb4 X'52756368206920646f62726f7374616e' FROM categories
        WHERE reference_key=_utf8mb4 X'727563682d692d646f62726f7374616e' AND slug=_utf8mb4 X'727563682d692d646f62726f7374616e';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472656e696e672d706572736f6e616c6e79',_utf8mb4 X'7472656e696e672d706572736f6e616c6e79',_utf8mb4 X'5472656e696e6720706572736f6e616c6e79',parent.id,3230,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'727563682d692d646f62726f7374616e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472656e696e6720706572736f6e616c6e79',_utf8mb4 X'5472656e696e6720706572736f6e616c6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'7472656e696e672d706572736f6e616c6e79' AND slug=_utf8mb4 X'7472656e696e672d706572736f6e616c6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6a6f6761',_utf8mb4 X'6a6f6761',_utf8mb4 X'4a6f6761',parent.id,3240,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'727563682d692d646f62726f7374616e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6a6f6761',_utf8mb4 X'4a6f6761' FROM categories
        WHERE reference_key=_utf8mb4 X'6a6f6761' AND slug=_utf8mb4 X'6a6f6761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646965746574796b61',_utf8mb4 X'646965746574796b61',_utf8mb4 X'446965746574796b61',parent.id,3250,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'727563682d692d646f62726f7374616e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646965746574796b61',_utf8mb4 X'446965746574796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'646965746574796b61' AND slug=_utf8mb4 X'646965746574796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7374726566612d77656c6c6e657373',_utf8mb4 X'7374726566612d77656c6c6e657373',_utf8mb4 X'5374726566612077656c6c6e657373',parent.id,3260,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'727563682d692d646f62726f7374616e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7374726566612077656c6c6e657373',_utf8mb4 X'5374726566612077656c6c6e657373' FROM categories
        WHERE reference_key=_utf8mb4 X'7374726566612d77656c6c6e657373' AND slug=_utf8mb4 X'7374726566612d77656c6c6e657373';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7265686162696c697461636a612d692d7370727a6574',_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574',_utf8mb4 X'5265686162696c697461636a612069207370727ac49974',parent.id,3270,_utf8mb4 X'6865617274',_utf8mb4 X'72657374726963746564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a64726f7769652d692d75726f6461';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7265686162696c697461636a612069207370727a6574',_utf8mb4 X'5265686162696c697461636a612069207370727ac49974' FROM categories
        WHERE reference_key=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574' AND slug=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66697a6a6f74657261706961',_utf8mb4 X'66697a6a6f74657261706961',_utf8mb4 X'46697a6a6f74657261706961',parent.id,3280,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66697a6a6f74657261706961',_utf8mb4 X'46697a6a6f74657261706961' FROM categories
        WHERE reference_key=_utf8mb4 X'66697a6a6f74657261706961' AND slug=_utf8mb4 X'66697a6a6f74657261706961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d7265686162696c69746163796a6e79',_utf8mb4 X'7370727a65742d7265686162696c69746163796a6e79',_utf8mb4 X'5370727ac49974207265686162696c69746163796a6e79',parent.id,3290,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6574207265686162696c69746163796a6e79',_utf8mb4 X'5370727ac49974207265686162696c69746163796a6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d7265686162696c69746163796a6e79' AND slug=_utf8mb4 X'7370727a65742d7265686162696c69746163796a6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616b6365736f7269612d6f72746f70656479637a6e65',_utf8mb4 X'616b6365736f7269612d6f72746f70656479637a6e65',_utf8mb4 X'416b6365736f726961206f72746f70656479637a6e65',parent.id,3300,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616b6365736f726961206f72746f70656479637a6e65',_utf8mb4 X'416b6365736f726961206f72746f70656479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'616b6365736f7269612d6f72746f70656479637a6e65' AND slug=_utf8mb4 X'616b6365736f7269612d6f72746f70656479637a6e65';

UPDATE categories SET reference_key=_utf8mb4 X'6669726d792d692d70727a656d79736c', sort_order=3310, icon=_utf8mb4 X'627269656663617365', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6669726d792d692d70727a656d79736c' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6669726d792d692d70727a656d79736c',_utf8mb4 X'6669726d792d692d70727a656d79736c',_utf8mb4 X'4669726d7920692070727a656d7973c582',NULL,3310,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6669726d7920692070727a656d79736c',_utf8mb4 X'4669726d7920692070727a656d7973c582' FROM categories
        WHERE reference_key=_utf8mb4 X'6669726d792d692d70727a656d79736c' AND slug=_utf8mb4 X'6669726d792d692d70727a656d79736c';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477',_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477',_utf8mb4 X'5779706f7361c5bc656e69652070727a65647369c49962696f72737477',parent.id,3320,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6669726d792d692d70727a656d79736c';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e69652070727a656473696562696f72737477',_utf8mb4 X'5779706f7361c5bc656e69652070727a65647369c49962696f72737477' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477' AND slug=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d62697572',_utf8mb4 X'7779706f73617a656e69652d62697572',_utf8mb4 X'5779706f7361c5bc656e69652062697572',parent.id,3330,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e69652062697572',_utf8mb4 X'5779706f7361c5bc656e69652062697572' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d62697572' AND slug=_utf8mb4 X'7779706f73617a656e69652d62697572';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d67617374726f6e6f6d6969',_utf8mb4 X'7779706f73617a656e69652d67617374726f6e6f6d6969',_utf8mb4 X'5779706f7361c5bc656e69652067617374726f6e6f6d6969',parent.id,3340,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e69652067617374726f6e6f6d6969',_utf8mb4 X'5779706f7361c5bc656e69652067617374726f6e6f6d6969' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d67617374726f6e6f6d6969' AND slug=_utf8mb4 X'7779706f73617a656e69652d67617374726f6e6f6d6969';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d736b6c65706f77',_utf8mb4 X'7779706f73617a656e69652d736b6c65706f77',_utf8mb4 X'5779706f7361c5bc656e696520736b6c6570c3b377',parent.id,3350,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e696520736b6c65706f77',_utf8mb4 X'5779706f7361c5bc656e696520736b6c6570c3b377' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d736b6c65706f77' AND slug=_utf8mb4 X'7779706f73617a656e69652d736b6c65706f77';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d686f74656c69',_utf8mb4 X'7779706f73617a656e69652d686f74656c69',_utf8mb4 X'5779706f7361c5bc656e696520686f74656c69',parent.id,3360,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e696520686f74656c69',_utf8mb4 X'5779706f7361c5bc656e696520686f74656c69' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d686f74656c69' AND slug=_utf8mb4 X'7779706f73617a656e69652d686f74656c69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61',_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61',_utf8mb4 X'4d61737a796e792069206c6f67697374796b61',parent.id,3370,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6669726d792d692d70727a656d79736c';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61737a796e792069206c6f67697374796b61',_utf8mb4 X'4d61737a796e792069206c6f67697374796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61' AND slug=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61737a796e792d70726f64756b63796a6e65',_utf8mb4 X'6d61737a796e792d70726f64756b63796a6e65',_utf8mb4 X'4d61737a796e792070726f64756b63796a6e65',parent.id,3380,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61737a796e792070726f64756b63796a6e65',_utf8mb4 X'4d61737a796e792070726f64756b63796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61737a796e792d70726f64756b63796a6e65' AND slug=_utf8mb4 X'6d61737a796e792d70726f64756b63796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75727a61647a656e69612d776172737a7461746f7765',_utf8mb4 X'75727a61647a656e69612d776172737a7461746f7765',_utf8mb4 X'55727ac485647a656e696120776172737a7461746f7765',parent.id,3390,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75727a61647a656e696120776172737a7461746f7765',_utf8mb4 X'55727ac485647a656e696120776172737a7461746f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'75727a61647a656e69612d776172737a7461746f7765' AND slug=_utf8mb4 X'75727a61647a656e69612d776172737a7461746f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776f7a6b692d7769646c6f7765',_utf8mb4 X'776f7a6b692d7769646c6f7765',_utf8mb4 X'57c3b37a6b6920776964c5826f7765',parent.id,3400,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776f7a6b69207769646c6f7765',_utf8mb4 X'57c3b37a6b6920776964c5826f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'776f7a6b692d7769646c6f7765' AND slug=_utf8mb4 X'776f7a6b692d7769646c6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726567616c792d6d6167617a796e6f7765',_utf8mb4 X'726567616c792d6d6167617a796e6f7765',_utf8mb4 X'52656761c58279206d6167617a796e6f7765',parent.id,3410,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726567616c79206d6167617a796e6f7765',_utf8mb4 X'52656761c58279206d6167617a796e6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'726567616c792d6d6167617a796e6f7765' AND slug=_utf8mb4 X'726567616c792d6d6167617a796e6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7773706f6c70726163612d623262',_utf8mb4 X'7773706f6c70726163612d623262',_utf8mb4 X'577370c3b3c582707261636120423242',parent.id,3420,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6669726d792d692d70727a656d79736c';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7773706f6c707261636120623262',_utf8mb4 X'577370c3b3c582707261636120423242' FROM categories
        WHERE reference_key=_utf8mb4 X'7773706f6c70726163612d623262' AND slug=_utf8mb4 X'7773706f6c70726163612d623262';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f737461776379',_utf8mb4 X'646f737461776379',_utf8mb4 X'446f737461776379',parent.id,3430,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7773706f6c70726163612d623262';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f737461776379',_utf8mb4 X'446f737461776379' FROM categories
        WHERE reference_key=_utf8mb4 X'646f737461776379' AND slug=_utf8mb4 X'646f737461776379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6477796b6f6e61776379',_utf8mb4 X'706f6477796b6f6e61776379',_utf8mb4 X'506f6477796b6f6e61776379',parent.id,3440,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7773706f6c70726163612d623262';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6477796b6f6e61776379',_utf8mb4 X'506f6477796b6f6e61776379' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6477796b6f6e61776379' AND slug=_utf8mb4 X'706f6477796b6f6e61776379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726f64756b636a612d6b6f6e7472616b746f7761',_utf8mb4 X'70726f64756b636a612d6b6f6e7472616b746f7761',_utf8mb4 X'50726f64756b636a61206b6f6e7472616b746f7761',parent.id,3450,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7773706f6c70726163612d623262';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726f64756b636a61206b6f6e7472616b746f7761',_utf8mb4 X'50726f64756b636a61206b6f6e7472616b746f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'70726f64756b636a612d6b6f6e7472616b746f7761' AND slug=_utf8mb4 X'70726f64756b636a612d6b6f6e7472616b746f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796e616a656d2d706f776965727a63686e692d6d6167617a796e6f77656a',_utf8mb4 X'77796e616a656d2d706f776965727a63686e692d6d6167617a796e6f77656a',_utf8mb4 X'57796e616a656d20706f776965727a63686e69206d6167617a796e6f77656a',parent.id,3460,_utf8mb4 X'627269656663617365',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7773706f6c70726163612d623262';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796e616a656d20706f776965727a63686e69206d6167617a796e6f77656a',_utf8mb4 X'57796e616a656d20706f776965727a63686e69206d6167617a796e6f77656a' FROM categories
        WHERE reference_key=_utf8mb4 X'77796e616a656d2d706f776965727a63686e692d6d6167617a796e6f77656a' AND slug=_utf8mb4 X'77796e616a656d2d706f776965727a63686e692d6d6167617a796e6f77656a';

UPDATE categories SET reference_key=_utf8mb4 X'726f6c6e696374776f', sort_order=3470, icon=_utf8mb4 X'6c656166', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'726f6c6e696374776f' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'726f6c6e696374776f',_utf8mb4 X'726f6c6e696374776f',_utf8mb4 X'526f6c6e696374776f',NULL,3470,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'726f6c6e696374776f',_utf8mb4 X'526f6c6e696374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'726f6c6e696374776f' AND slug=_utf8mb4 X'726f6c6e696374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61737a796e792d726f6c6e69637a65',_utf8mb4 X'6d61737a796e792d726f6c6e69637a65',_utf8mb4 X'4d61737a796e7920726f6c6e69637a65',parent.id,3480,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f6c6e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61737a796e7920726f6c6e69637a65',_utf8mb4 X'4d61737a796e7920726f6c6e69637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65' AND slug=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'636961676e696b69',_utf8mb4 X'636961676e696b69',_utf8mb4 X'4369c485676e696b69',parent.id,3490,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'636961676e696b69',_utf8mb4 X'4369c485676e696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'636961676e696b69' AND slug=_utf8mb4 X'636961676e696b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6d62616a6e79',_utf8mb4 X'6b6f6d62616a6e79',_utf8mb4 X'4b6f6d62616a6e79',parent.id,3500,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6d62616a6e79',_utf8mb4 X'4b6f6d62616a6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6d62616a6e79' AND slug=_utf8mb4 X'6b6f6d62616a6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'637a657363692d726f6c6e69637a65',_utf8mb4 X'637a657363692d726f6c6e69637a65',_utf8mb4 X'437ac499c59b636920726f6c6e69637a65',parent.id,3510,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'637a6573636920726f6c6e69637a65',_utf8mb4 X'437ac499c59b636920726f6c6e69637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'637a657363692d726f6c6e69637a65' AND slug=_utf8mb4 X'637a657363692d726f6c6e69637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d61737a796e792d7361646f776e69637a65',_utf8mb4 X'6d61737a796e792d7361646f776e69637a65',_utf8mb4 X'4d61737a796e79207361646f776e69637a65',parent.id,3520,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d61737a796e79207361646f776e69637a65',_utf8mb4 X'4d61737a796e79207361646f776e69637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'6d61737a796e792d7361646f776e69637a65' AND slug=_utf8mb4 X'6d61737a796e792d7361646f776e69637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70726f64756b636a612d726f6c6e69637a61',_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61',_utf8mb4 X'50726f64756b636a6120726f6c6e69637a61',parent.id,3530,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f6c6e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70726f64756b636a6120726f6c6e69637a61',_utf8mb4 X'50726f64756b636a6120726f6c6e69637a61' FROM categories
        WHERE reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61' AND slug=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a626f7a61',_utf8mb4 X'7a626f7a61',_utf8mb4 X'5a626fc5bc61',parent.id,3540,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a626f7a61',_utf8mb4 X'5a626fc5bc61' FROM categories
        WHERE reference_key=_utf8mb4 X'7a626f7a61' AND slug=_utf8mb4 X'7a626f7a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f776f63652d692d7761727a797761',_utf8mb4 X'6f776f63652d692d7761727a797761',_utf8mb4 X'4f776f63652069207761727a797761',parent.id,3550,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f776f63652069207761727a797761',_utf8mb4 X'4f776f63652069207761727a797761' FROM categories
        WHERE reference_key=_utf8mb4 X'6f776f63652d692d7761727a797761' AND slug=_utf8mb4 X'6f776f63652d692d7761727a797761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7361647a6f6e6b69',_utf8mb4 X'7361647a6f6e6b69',_utf8mb4 X'5361647a6f6e6b69',parent.id,3560,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7361647a6f6e6b69',_utf8mb4 X'5361647a6f6e6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7361647a6f6e6b69' AND slug=_utf8mb4 X'7361647a6f6e6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d646f2d6e617761646e69616e69612d7570726177',_utf8mb4 X'7370727a65742d646f2d6e617761646e69616e69612d7570726177',_utf8mb4 X'5370727ac4997420646f206e617761646e69616e6961207570726177',parent.id,3570,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a657420646f206e617761646e69616e6961207570726177',_utf8mb4 X'5370727ac4997420646f206e617761646e69616e6961207570726177' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d646f2d6e617761646e69616e69612d7570726177' AND slug=_utf8mb4 X'7370727a65742d646f2d6e617761646e69616e69612d7570726177';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d726f6c6e69637a65',_utf8mb4 X'75736c7567692d726f6c6e69637a65',_utf8mb4 X'5573c58275676920726f6c6e69637a65',parent.id,3580,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'726f6c6e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c75676920726f6c6e69637a65',_utf8mb4 X'5573c58275676920726f6c6e69637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d726f6c6e69637a65' AND slug=_utf8mb4 X'75736c7567692d726f6c6e69637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75736c7567692d706f6c6f7765',_utf8mb4 X'75736c7567692d706f6c6f7765',_utf8mb4 X'5573c58275676920706f6c6f7765',parent.id,3590,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c7567692d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75736c75676920706f6c6f7765',_utf8mb4 X'5573c58275676920706f6c6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'75736c7567692d706f6c6f7765' AND slug=_utf8mb4 X'75736c7567692d706f6c6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7472616e73706f72742d726f6c6e69637a79',_utf8mb4 X'7472616e73706f72742d726f6c6e69637a79',_utf8mb4 X'5472616e73706f727420726f6c6e69637a79',parent.id,3600,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c7567692d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7472616e73706f727420726f6c6e69637a79',_utf8mb4 X'5472616e73706f727420726f6c6e69637a79' FROM categories
        WHERE reference_key=_utf8mb4 X'7472616e73706f72742d726f6c6e69637a79' AND slug=_utf8mb4 X'7472616e73706f72742d726f6c6e69637a79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7365727769732d6d61737a796e2d726f6c6e69637a796368',_utf8mb4 X'7365727769732d6d61737a796e2d726f6c6e69637a796368',_utf8mb4 X'536572776973206d61737a796e20726f6c6e69637a796368',parent.id,3610,_utf8mb4 X'6c656166',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75736c7567692d726f6c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'736572776973206d61737a796e20726f6c6e69637a796368',_utf8mb4 X'536572776973206d61737a796e20726f6c6e69637a796368' FROM categories
        WHERE reference_key=_utf8mb4 X'7365727769732d6d61737a796e2d726f6c6e69637a796368' AND slug=_utf8mb4 X'7365727769732d6d61737a796e2d726f6c6e69637a796368';

UPDATE categories SET reference_key=_utf8mb4 X'77796461727a656e6961', sort_order=3620, icon=_utf8mb4 X'63616c656e646172', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'77796461727a656e6961' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796461727a656e6961',_utf8mb4 X'77796461727a656e6961',_utf8mb4 X'57796461727a656e6961',NULL,3620,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796461727a656e6961',_utf8mb4 X'57796461727a656e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'77796461727a656e6961' AND slug=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796461727a656e69612d6d69656a736b6965',_utf8mb4 X'77796461727a656e69612d6d69656a736b6965',_utf8mb4 X'57796461727a656e6961206d69656a736b6965',parent.id,3630,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796461727a656e6961206d69656a736b6965',_utf8mb4 X'57796461727a656e6961206d69656a736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965' AND slug=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6e63657274792d692d666573746977616c65',_utf8mb4 X'6b6f6e63657274792d692d666573746977616c65',_utf8mb4 X'4b6f6e6365727479206920666573746977616c65',parent.id,3640,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6e6365727479206920666573746977616c65',_utf8mb4 X'4b6f6e6365727479206920666573746977616c65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6e63657274792d692d666573746977616c65' AND slug=_utf8mb4 X'6b6f6e63657274792d692d666573746977616c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74617267692d692d6b6965726d61737a65',_utf8mb4 X'74617267692d692d6b6965726d61737a65',_utf8mb4 X'54617267692069206b6965726d61737a65',parent.id,3650,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74617267692069206b6965726d61737a65',_utf8mb4 X'54617267692069206b6965726d61737a65' FROM categories
        WHERE reference_key=_utf8mb4 X'74617267692d692d6b6965726d61737a65' AND slug=_utf8mb4 X'74617267692d692d6b6965726d61737a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'737061636572792d6d69656a736b6965',_utf8mb4 X'737061636572792d6d69656a736b6965',_utf8mb4 X'53706163657279206d69656a736b6965',parent.id,3660,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706163657279206d69656a736b6965',_utf8mb4 X'53706163657279206d69656a736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'737061636572792d6d69656a736b6965' AND slug=_utf8mb4 X'737061636572792d6d69656a736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f746b616e69612d7361736965647a6b6965',_utf8mb4 X'73706f746b616e69612d7361736965647a6b6965',_utf8mb4 X'53706f746b616e69612073c485736965647a6b6965',parent.id,3670,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e69612d6d69656a736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f746b616e6961207361736965647a6b6965',_utf8mb4 X'53706f746b616e69612073c485736965647a6b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f746b616e69612d7361736965647a6b6965' AND slug=_utf8mb4 X'73706f746b616e69612d7361736965647a6b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65',_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65',_utf8mb4 X'576172737a746174792069206b6f6e666572656e636a65',parent.id,3680,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776172737a746174792069206b6f6e666572656e636a65',_utf8mb4 X'576172737a746174792069206b6f6e666572656e636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65' AND slug=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776172737a746174792d686f626279737479637a6e65',_utf8mb4 X'776172737a746174792d686f626279737479637a6e65',_utf8mb4 X'576172737a7461747920686f626279737479637a6e65',parent.id,3690,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776172737a7461747920686f626279737479637a6e65',_utf8mb4 X'576172737a7461747920686f626279737479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'776172737a746174792d686f626279737479637a6e65' AND slug=_utf8mb4 X'776172737a746174792d686f626279737479637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6e666572656e636a65',_utf8mb4 X'6b6f6e666572656e636a65',_utf8mb4 X'4b6f6e666572656e636a65',parent.id,3700,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6e666572656e636a65',_utf8mb4 X'4b6f6e666572656e636a65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6e666572656e636a65' AND slug=_utf8mb4 X'6b6f6e666572656e636a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73706f746b616e69612d6272616e7a6f7765',_utf8mb4 X'73706f746b616e69612d6272616e7a6f7765',_utf8mb4 X'53706f746b616e6961206272616ec5bc6f7765',parent.id,3710,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73706f746b616e6961206272616e7a6f7765',_utf8mb4 X'53706f746b616e6961206272616ec5bc6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'73706f746b616e69612d6272616e7a6f7765' AND slug=_utf8mb4 X'73706f746b616e69612d6272616e7a6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'73656d696e61726961',_utf8mb4 X'73656d696e61726961',_utf8mb4 X'53656d696e61726961',parent.id,3720,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a746174792d692d6b6f6e666572656e636a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'73656d696e61726961',_utf8mb4 X'53656d696e61726961' FROM categories
        WHERE reference_key=_utf8mb4 X'73656d696e61726961' AND slug=_utf8mb4 X'73656d696e61726961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'75726f637a7973746f736369',_utf8mb4 X'75726f637a7973746f736369',_utf8mb4 X'55726f637a7973746fc59b6369',parent.id,3730,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'75726f637a7973746f736369',_utf8mb4 X'55726f637a7973746fc59b6369' FROM categories
        WHERE reference_key=_utf8mb4 X'75726f637a7973746f736369' AND slug=_utf8mb4 X'75726f637a7973746f736369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a796a656369612d7072797761746e65',_utf8mb4 X'70727a796a656369612d7072797761746e65',_utf8mb4 X'50727a796ac499636961207072797761746e65',parent.id,3740,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a796a65636961207072797761746e65',_utf8mb4 X'50727a796ac499636961207072797761746e65' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a796a656369612d7072797761746e65' AND slug=_utf8mb4 X'70727a796a656369612d7072797761746e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6576656e74792d6669726d6f7765',_utf8mb4 X'6576656e74792d6669726d6f7765',_utf8mb4 X'4576656e7479206669726d6f7765',parent.id,3750,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6576656e7479206669726d6f7765',_utf8mb4 X'4576656e7479206669726d6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6576656e74792d6669726d6f7765' AND slug=_utf8mb4 X'6576656e74792d6669726d6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796461727a656e69612d726f647a696e6e65',_utf8mb4 X'77796461727a656e69612d726f647a696e6e65',_utf8mb4 X'57796461727a656e696120726f647a696e6e65',parent.id,3760,_utf8mb4 X'63616c656e646172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'75726f637a7973746f736369';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796461727a656e696120726f647a696e6e65',_utf8mb4 X'57796461727a656e696120726f647a696e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'77796461727a656e69612d726f647a696e6e65' AND slug=_utf8mb4 X'77796461727a656e69612d726f647a696e6e65';

UPDATE categories SET reference_key=_utf8mb4 X'747572797374796b61', sort_order=3770, icon=_utf8mb4 X'70696e', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'747572797374796b61' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'747572797374796b61',_utf8mb4 X'747572797374796b61',_utf8mb4 X'547572797374796b61',NULL,3770,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'747572797374796b61',_utf8mb4 X'547572797374796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'747572797374796b61' AND slug=_utf8mb4 X'747572797374796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6f636c656769',_utf8mb4 X'6e6f636c656769',_utf8mb4 X'4e6f636c656769',parent.id,3780,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e6f636c656769',_utf8mb4 X'4e6f636c656769' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6f636c656769' AND slug=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6b6f6a652d676f7363696e6e65',_utf8mb4 X'706f6b6f6a652d676f7363696e6e65',_utf8mb4 X'506f6b6f6a6520676fc59b63696e6e65',parent.id,3790,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6b6f6a6520676f7363696e6e65',_utf8mb4 X'506f6b6f6a6520676fc59b63696e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6b6f6a652d676f7363696e6e65' AND slug=_utf8mb4 X'706f6b6f6a652d676f7363696e6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6170617274616d656e74792d6b726f746b6f7465726d696e6f7765',_utf8mb4 X'6170617274616d656e74792d6b726f746b6f7465726d696e6f7765',_utf8mb4 X'4170617274616d656e7479206b72c3b3746b6f7465726d696e6f7765',parent.id,3800,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6170617274616d656e7479206b726f746b6f7465726d696e6f7765',_utf8mb4 X'4170617274616d656e7479206b72c3b3746b6f7465726d696e6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6170617274616d656e74792d6b726f746b6f7465726d696e6f7765' AND slug=_utf8mb4 X'6170617274616d656e74792d6b726f746b6f7465726d696e6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f6d6b692d7779706f637a796e6b6f7765',_utf8mb4 X'646f6d6b692d7779706f637a796e6b6f7765',_utf8mb4 X'446f6d6b69207779706f637a796e6b6f7765',parent.id,3810,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f6d6b69207779706f637a796e6b6f7765',_utf8mb4 X'446f6d6b69207779706f637a796e6b6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'646f6d6b692d7779706f637a796e6b6f7765' AND slug=_utf8mb4 X'646f6d6b692d7779706f637a796e6b6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6c612d6e616d696f746f7765',_utf8mb4 X'706f6c612d6e616d696f746f7765',_utf8mb4 X'506f6c61206e616d696f746f7765',parent.id,3820,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6c61206e616d696f746f7765',_utf8mb4 X'506f6c61206e616d696f746f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6c612d6e616d696f746f7765' AND slug=_utf8mb4 X'706f6c612d6e616d696f746f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779636965637a6b69',_utf8mb4 X'7779636965637a6b69',_utf8mb4 X'5779636965637a6b69',parent.id,3830,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779636965637a6b69',_utf8mb4 X'5779636965637a6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7779636965637a6b69' AND slug=_utf8mb4 X'7779636965637a6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a776965647a616e69652d776172737a617779',_utf8mb4 X'7a776965647a616e69652d776172737a617779',_utf8mb4 X'5a776965647a616e696520576172737a617779',parent.id,3840,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779636965637a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a776965647a616e696520776172737a617779',_utf8mb4 X'5a776965647a616e696520576172737a617779' FROM categories
        WHERE reference_key=_utf8mb4 X'7a776965647a616e69652d776172737a617779' AND slug=_utf8mb4 X'7a776965647a616e69652d776172737a617779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779636965637a6b692d6a65646e6f646e696f7765',_utf8mb4 X'7779636965637a6b692d6a65646e6f646e696f7765',_utf8mb4 X'5779636965637a6b69206a65646e6f646e696f7765',parent.id,3850,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779636965637a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779636965637a6b69206a65646e6f646e696f7765',_utf8mb4 X'5779636965637a6b69206a65646e6f646e696f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'7779636965637a6b692d6a65646e6f646e696f7765' AND slug=_utf8mb4 X'7779636965637a6b692d6a65646e6f646e696f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779636965637a6b692d726f7765726f7765',_utf8mb4 X'7779636965637a6b692d726f7765726f7765',_utf8mb4 X'5779636965637a6b6920726f7765726f7765',parent.id,3860,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779636965637a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779636965637a6b6920726f7765726f7765',_utf8mb4 X'5779636965637a6b6920726f7765726f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'7779636965637a6b692d726f7765726f7765' AND slug=_utf8mb4 X'7779636965637a6b692d726f7765726f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796a617a64792d726f647a696e6e65',_utf8mb4 X'77796a617a64792d726f647a696e6e65',_utf8mb4 X'57796a617a647920726f647a696e6e65',parent.id,3870,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779636965637a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796a617a647920726f647a696e6e65',_utf8mb4 X'57796a617a647920726f647a696e6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'77796a617a64792d726f647a696e6e65' AND slug=_utf8mb4 X'77796a617a64792d726f647a696e6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65',_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65',_utf8mb4 X'5779706f7361c5bc656e696520706f6472c3b3c5bc6e65',parent.id,3880,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'747572797374796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e696520706f64726f7a6e65',_utf8mb4 X'5779706f7361c5bc656e696520706f6472c3b3c5bc6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65' AND slug=_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77616c697a6b692d692d746f7262792d706f64726f7a6e65',_utf8mb4 X'77616c697a6b692d692d746f7262792d706f64726f7a6e65',_utf8mb4 X'57616c697a6b69206920746f72627920706f6472c3b3c5bc6e65',parent.id,3890,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77616c697a6b69206920746f72627920706f64726f7a6e65',_utf8mb4 X'57616c697a6b69206920746f72627920706f6472c3b3c5bc6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'77616c697a6b692d692d746f7262792d706f64726f7a6e65' AND slug=_utf8mb4 X'77616c697a6b692d692d746f7262792d706f64726f7a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d6b656d70696e676f7779',_utf8mb4 X'7370727a65742d6b656d70696e676f7779',_utf8mb4 X'5370727ac49974206b656d70696e676f7779',parent.id,3900,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6574206b656d70696e676f7779',_utf8mb4 X'5370727ac49974206b656d70696e676f7779' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d6b656d70696e676f7779' AND slug=_utf8mb4 X'7370727a65742d6b656d70696e676f7779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f7a79637a616c6e69652d74757279737479637a6e65',_utf8mb4 X'7779706f7a79637a616c6e69652d74757279737479637a6e65',_utf8mb4 X'5779706fc5bc79637a616c6e69652074757279737479637a6e65',parent.id,3910,_utf8mb4 X'70696e',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779706f73617a656e69652d706f64726f7a6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f7a79637a616c6e69652074757279737479637a6e65',_utf8mb4 X'5779706fc5bc79637a616c6e69652074757279737479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f7a79637a616c6e69652d74757279737479637a6e65' AND slug=_utf8mb4 X'7779706f7a79637a616c6e69652d74757279737479637a6e65';

UPDATE categories SET reference_key=_utf8mb4 X'6f6464616d2d7a612d6461726d6f', sort_order=3920, icon=_utf8mb4 X'6865617274', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6f6464616d2d7a612d6461726d6f' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6f6464616d2d7a612d6461726d6f',_utf8mb4 X'6f6464616d2d7a612d6461726d6f',_utf8mb4 X'4f6464616d207a61206461726d6f',NULL,3920,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6f6464616d207a61206461726d6f',_utf8mb4 X'4f6464616d207a61206461726d6f' FROM categories
        WHERE reference_key=_utf8mb4 X'6f6464616d2d7a612d6461726d6f' AND slug=_utf8mb4 X'6f6464616d2d7a612d6461726d6f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'646f2d70727a656b617a616e6961',_utf8mb4 X'646f2d70727a656b617a616e6961',_utf8mb4 X'446f2070727a656b617a616e6961',parent.id,3930,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6f6464616d2d7a612d6461726d6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'646f2070727a656b617a616e6961',_utf8mb4 X'446f2070727a656b617a616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961' AND slug=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d646f2d6f6464616e6961',_utf8mb4 X'6d65626c652d646f2d6f6464616e6961',_utf8mb4 X'4d65626c6520646f206f6464616e6961',parent.id,3940,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c6520646f206f6464616e6961',_utf8mb4 X'4d65626c6520646f206f6464616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d6f6464616e6961' AND slug=_utf8mb4 X'6d65626c652d646f2d6f6464616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'756272616e69612d646f2d6f6464616e6961',_utf8mb4 X'756272616e69612d646f2d6f6464616e6961',_utf8mb4 X'556272616e696120646f206f6464616e6961',parent.id,3950,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'756272616e696120646f206f6464616e6961',_utf8mb4 X'556272616e696120646f206f6464616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'756272616e69612d646f2d6f6464616e6961' AND slug=_utf8mb4 X'756272616e69612d646f2d6f6464616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779706f73617a656e69652d6b756368656e6e652d646f2d6f6464616e6961',_utf8mb4 X'7779706f73617a656e69652d6b756368656e6e652d646f2d6f6464616e6961',_utf8mb4 X'5779706f7361c5bc656e6965206b756368656e6e6520646f206f6464616e6961',parent.id,3960,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779706f73617a656e6965206b756368656e6e6520646f206f6464616e6961',_utf8mb4 X'5779706f7361c5bc656e6965206b756368656e6e6520646f206f6464616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d6b756368656e6e652d646f2d6f6464616e6961' AND slug=_utf8mb4 X'7779706f73617a656e69652d6b756368656e6e652d646f2d6f6464616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b7369617a6b692d646f2d6f6464616e6961',_utf8mb4 X'6b7369617a6b692d646f2d6f6464616e6961',_utf8mb4 X'4b7369c485c5bc6b6920646f206f6464616e6961',parent.id,3970,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b7369617a6b6920646f206f6464616e6961',_utf8mb4 X'4b7369c485c5bc6b6920646f206f6464616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6b7369617a6b692d646f2d6f6464616e6961' AND slug=_utf8mb4 X'6b7369617a6b692d646f2d6f6464616e6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a616261776b692d646f2d6f6464616e6961',_utf8mb4 X'7a616261776b692d646f2d6f6464616e6961',_utf8mb4 X'5a616261776b6920646f206f6464616e6961',parent.id,3980,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'646f2d70727a656b617a616e6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a616261776b6920646f206f6464616e6961',_utf8mb4 X'5a616261776b6920646f206f6464616e6961' FROM categories
        WHERE reference_key=_utf8mb4 X'7a616261776b692d646f2d6f6464616e6961' AND slug=_utf8mb4 X'7a616261776b692d646f2d6f6464616e6961';

UPDATE categories SET reference_key=_utf8mb4 X'7a616d69656e6965', sort_order=3990, icon=_utf8mb4 X'746167', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'7a616d69656e6965' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a616d69656e6965',_utf8mb4 X'7a616d69656e6965',_utf8mb4 X'5a616d69656e69c499',NULL,3990,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a616d69656e6965',_utf8mb4 X'5a616d69656e69c499' FROM categories
        WHERE reference_key=_utf8mb4 X'7a616d69656e6965' AND slug=_utf8mb4 X'7a616d69656e6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796d69616e612d727a65637a79',_utf8mb4 X'77796d69616e612d727a65637a79',_utf8mb4 X'57796d69616e6120727a65637a79',parent.id,4000,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7a616d69656e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796d69616e6120727a65637a79',_utf8mb4 X'57796d69616e6120727a65637a79' FROM categories
        WHERE reference_key=_utf8mb4 X'77796d69616e612d727a65637a79' AND slug=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796d69616e612d6b7369617a656b',_utf8mb4 X'77796d69616e612d6b7369617a656b',_utf8mb4 X'57796d69616e61206b7369c485c5bc656b',parent.id,4010,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796d69616e61206b7369617a656b',_utf8mb4 X'57796d69616e61206b7369c485c5bc656b' FROM categories
        WHERE reference_key=_utf8mb4 X'77796d69616e612d6b7369617a656b' AND slug=_utf8mb4 X'77796d69616e612d6b7369617a656b';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796d69616e612d6b6f6c656b636a69',_utf8mb4 X'77796d69616e612d6b6f6c656b636a69',_utf8mb4 X'57796d69616e61206b6f6c656b636a69',parent.id,4020,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796d69616e61206b6f6c656b636a69',_utf8mb4 X'57796d69616e61206b6f6c656b636a69' FROM categories
        WHERE reference_key=_utf8mb4 X'77796d69616e612d6b6f6c656b636a69' AND slug=_utf8mb4 X'77796d69616e612d6b6f6c656b636a69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796d69616e612d7779706f73617a656e69612d646f6d75',_utf8mb4 X'77796d69616e612d7779706f73617a656e69612d646f6d75',_utf8mb4 X'57796d69616e61207779706f7361c5bc656e696120646f6d75',parent.id,4030,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796d69616e61207779706f73617a656e696120646f6d75',_utf8mb4 X'57796d69616e61207779706f7361c5bc656e696120646f6d75' FROM categories
        WHERE reference_key=_utf8mb4 X'77796d69616e612d7779706f73617a656e69612d646f6d75' AND slug=_utf8mb4 X'77796d69616e612d7779706f73617a656e69612d646f6d75';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77796d69616e612d656c656b74726f6e696b69',_utf8mb4 X'77796d69616e612d656c656b74726f6e696b69',_utf8mb4 X'57796d69616e6120656c656b74726f6e696b69',parent.id,4040,_utf8mb4 X'746167',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77796d69616e6120656c656b74726f6e696b69',_utf8mb4 X'57796d69616e6120656c656b74726f6e696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'77796d69616e612d656c656b74726f6e696b69' AND slug=_utf8mb4 X'77796d69616e612d656c656b74726f6e696b69';

UPDATE categories SET reference_key=_utf8mb4 X'706f7a6f7374616c65', sort_order=4050, icon=_utf8mb4 X'67726964', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'706f7a6f7374616c65' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f7a6f7374616c65',_utf8mb4 X'706f7a6f7374616c65',_utf8mb4 X'506f7a6f737461c58265',NULL,4050,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f7a6f7374616c65',_utf8mb4 X'506f7a6f737461c58265' FROM categories
        WHERE reference_key=_utf8mb4 X'706f7a6f7374616c65' AND slug=_utf8mb4 X'706f7a6f7374616c65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370726177792d6c6f6b616c6e65',_utf8mb4 X'7370726177792d6c6f6b616c6e65',_utf8mb4 X'537072617779206c6f6b616c6e65',parent.id,4060,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'706f7a6f7374616c65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737072617779206c6f6b616c6e65',_utf8mb4 X'537072617779206c6f6b616c6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7370726177792d6c6f6b616c6e65' AND slug=_utf8mb4 X'7370726177792d6c6f6b616c6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a677562792d692d7a6e616c657a696f6e65',_utf8mb4 X'7a677562792d692d7a6e616c657a696f6e65',_utf8mb4 X'5a677562792069207a6e616c657a696f6e65',parent.id,4070,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7370726177792d6c6f6b616c6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a677562792069207a6e616c657a696f6e65',_utf8mb4 X'5a677562792069207a6e616c657a696f6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7a677562792d692d7a6e616c657a696f6e65' AND slug=_utf8mb4 X'7a677562792d692d7a6e616c657a696f6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6d756e696b6174792d7361736965647a6b6965',_utf8mb4 X'6b6f6d756e696b6174792d7361736965647a6b6965',_utf8mb4 X'4b6f6d756e696b6174792073c485736965647a6b6965',parent.id,4080,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7370726177792d6c6f6b616c6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6d756e696b617479207361736965647a6b6965',_utf8mb4 X'4b6f6d756e696b6174792073c485736965647a6b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6d756e696b6174792d7361736965647a6b6965' AND slug=_utf8mb4 X'6b6f6d756e696b6174792d7361736965647a6b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f6d6f632d7361736965647a6b61',_utf8mb4 X'706f6d6f632d7361736965647a6b61',_utf8mb4 X'506f6d6f632073c485736965647a6b61',parent.id,4090,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7370726177792d6c6f6b616c6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f6d6f63207361736965647a6b61',_utf8mb4 X'506f6d6f632073c485736965647a6b61' FROM categories
        WHERE reference_key=_utf8mb4 X'706f6d6f632d7361736965647a6b61' AND slug=_utf8mb4 X'706f6d6f632d7361736965647a6b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f7a6f7374616c652d6f676c6f737a656e69612d6c6f6b616c6e65',_utf8mb4 X'706f7a6f7374616c652d6f676c6f737a656e69612d6c6f6b616c6e65',_utf8mb4 X'506f7a6f737461c58265206f67c5826f737a656e6961206c6f6b616c6e65',parent.id,4100,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7370726177792d6c6f6b616c6e65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f7a6f7374616c65206f676c6f737a656e6961206c6f6b616c6e65',_utf8mb4 X'506f7a6f737461c58265206f67c5826f737a656e6961206c6f6b616c6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'706f7a6f7374616c652d6f676c6f737a656e69612d6c6f6b616c6e65' AND slug=_utf8mb4 X'706f7a6f7374616c652d6f676c6f737a656e69612d6c6f6b616c6e65';

UPDATE categories SET reference_key=_utf8mb4 X'6b756c74757261', sort_order=4110, icon=_utf8mb4 X'73746172', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6b756c74757261' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b756c74757261',_utf8mb4 X'6b756c74757261',_utf8mb4 X'4b756c74757261',NULL,4110,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b756c74757261',_utf8mb4 X'4b756c74757261' FROM categories
        WHERE reference_key=_utf8mb4 X'6b756c74757261' AND slug=_utf8mb4 X'6b756c74757261';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'737a74756b612d692d7363656e61',_utf8mb4 X'737a74756b612d692d7363656e61',_utf8mb4 X'537a74756b612069207363656e61',parent.id,4120,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b756c74757261';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737a74756b612069207363656e61',_utf8mb4 X'537a74756b612069207363656e61' FROM categories
        WHERE reference_key=_utf8mb4 X'737a74756b612d692d7363656e61' AND slug=_utf8mb4 X'737a74756b612d692d7363656e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7465617472',_utf8mb4 X'7465617472',_utf8mb4 X'5465617472',parent.id,4130,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'737a74756b612d692d7363656e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7465617472',_utf8mb4 X'5465617472' FROM categories
        WHERE reference_key=_utf8mb4 X'7465617472' AND slug=_utf8mb4 X'7465617472';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'77797374617779',_utf8mb4 X'77797374617779',_utf8mb4 X'57797374617779',parent.id,4140,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'737a74756b612d692d7363656e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'77797374617779',_utf8mb4 X'57797374617779' FROM categories
        WHERE reference_key=_utf8mb4 X'77797374617779' AND slug=_utf8mb4 X'77797374617779';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b696e6f2d73747564796a6e65',_utf8mb4 X'6b696e6f2d73747564796a6e65',_utf8mb4 X'4b696e6f2073747564796a6e65',parent.id,4150,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'737a74756b612d692d7363656e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b696e6f2073747564796a6e65',_utf8mb4 X'4b696e6f2073747564796a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'6b696e6f2d73747564796a6e65' AND slug=_utf8mb4 X'6b696e6f2d73747564796a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'74616e696563',_utf8mb4 X'74616e696563',_utf8mb4 X'54616e696563',parent.id,4160,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'737a74756b612d692d7363656e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'74616e696563',_utf8mb4 X'54616e696563' FROM categories
        WHERE reference_key=_utf8mb4 X'74616e696563' AND slug=_utf8mb4 X'74616e696563';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d757a796b61',_utf8mb4 X'6d757a796b61',_utf8mb4 X'4d757a796b61',parent.id,4170,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b756c74757261';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d757a796b61',_utf8mb4 X'4d757a796b61' FROM categories
        WHERE reference_key=_utf8mb4 X'6d757a796b61' AND slug=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e737472756d656e74792d6b6c617769737a6f7765',_utf8mb4 X'696e737472756d656e74792d6b6c617769737a6f7765',_utf8mb4 X'496e737472756d656e7479206b6c617769737a6f7765',parent.id,4180,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e737472756d656e7479206b6c617769737a6f7765',_utf8mb4 X'496e737472756d656e7479206b6c617769737a6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'696e737472756d656e74792d6b6c617769737a6f7765' AND slug=_utf8mb4 X'696e737472756d656e74792d6b6c617769737a6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'696e737472756d656e74792d737472756e6f7765',_utf8mb4 X'696e737472756d656e74792d737472756e6f7765',_utf8mb4 X'496e737472756d656e747920737472756e6f7765',parent.id,4190,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'696e737472756d656e747920737472756e6f7765',_utf8mb4 X'496e737472756d656e747920737472756e6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'696e737472756d656e74792d737472756e6f7765' AND slug=_utf8mb4 X'696e737472756d656e74792d737472756e6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7065726b75736a61',_utf8mb4 X'7065726b75736a61',_utf8mb4 X'5065726b75736a61',parent.id,4200,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7065726b75736a61',_utf8mb4 X'5065726b75736a61' FROM categories
        WHERE reference_key=_utf8mb4 X'7065726b75736a61' AND slug=_utf8mb4 X'7065726b75736a61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7370727a65742d7363656e69637a6e79',_utf8mb4 X'7370727a65742d7363656e69637a6e79',_utf8mb4 X'5370727ac49974207363656e69637a6e79',parent.id,4210,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7370727a6574207363656e69637a6e79',_utf8mb4 X'5370727ac49974207363656e69637a6e79' FROM categories
        WHERE reference_key=_utf8mb4 X'7370727a65742d7363656e69637a6e79' AND slug=_utf8mb4 X'7370727a65742d7363656e69637a6e79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e757479',_utf8mb4 X'6e757479',_utf8mb4 X'4e757479',parent.id,4220,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d757a796b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e757479',_utf8mb4 X'4e757479' FROM categories
        WHERE reference_key=_utf8mb4 X'6e757479' AND slug=_utf8mb4 X'6e757479';

UPDATE categories SET reference_key=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69', sort_order=4230, icon=_utf8mb4 X'73746172', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6c656b636a652d692d616e74796b69',_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69',_utf8mb4 X'4b6f6c656b636a65206920616e74796b69',NULL,4230,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6c656b636a65206920616e74796b69',_utf8mb4 X'4b6f6c656b636a65206920616e74796b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69' AND slug=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965',_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965',_utf8mb4 X'50727a65646d696f7479206b6f6c656b636a6f6e6572736b6965',parent.id,4240,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70727a65646d696f7479206b6f6c656b636a6f6e6572736b6965',_utf8mb4 X'50727a65646d696f7479206b6f6c656b636a6f6e6572736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965' AND slug=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6f6e6574792d692d62616e6b6e6f7479',_utf8mb4 X'6d6f6e6574792d692d62616e6b6e6f7479',_utf8mb4 X'4d6f6e65747920692062616e6b6e6f7479',parent.id,4250,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6f6e65747920692062616e6b6e6f7479',_utf8mb4 X'4d6f6e65747920692062616e6b6e6f7479' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6f6e6574792d692d62616e6b6e6f7479' AND slug=_utf8mb4 X'6d6f6e6574792d692d62616e6b6e6f7479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7a6e61637a6b69',_utf8mb4 X'7a6e61637a6b69',_utf8mb4 X'5a6e61637a6b69',parent.id,4260,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7a6e61637a6b69',_utf8mb4 X'5a6e61637a6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'7a6e61637a6b69' AND slug=_utf8mb4 X'7a6e61637a6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f637a746f776b69',_utf8mb4 X'706f637a746f776b69',_utf8mb4 X'506f637a74c3b3776b69',parent.id,4270,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f637a746f776b69',_utf8mb4 X'506f637a74c3b3776b69' FROM categories
        WHERE reference_key=_utf8mb4 X'706f637a746f776b69' AND slug=_utf8mb4 X'706f637a746f776b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66696775726b69',_utf8mb4 X'66696775726b69',_utf8mb4 X'46696775726b69',parent.id,4280,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66696775726b69',_utf8mb4 X'46696775726b69' FROM categories
        WHERE reference_key=_utf8mb4 X'66696775726b69' AND slug=_utf8mb4 X'66696775726b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'70616d6961746b692d686973746f7279637a6e65',_utf8mb4 X'70616d6961746b692d686973746f7279637a6e65',_utf8mb4 X'50616d69c485746b6920686973746f7279637a6e65',parent.id,4290,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'70616d6961746b6920686973746f7279637a6e65',_utf8mb4 X'50616d69c485746b6920686973746f7279637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'70616d6961746b692d686973746f7279637a6e65' AND slug=_utf8mb4 X'70616d6961746b692d686973746f7279637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'616e74796b692d692d777a6f726e696374776f',_utf8mb4 X'616e74796b692d692d777a6f726e696374776f',_utf8mb4 X'416e74796b69206920777a6f726e696374776f',parent.id,4300,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b6f6c656b636a652d692d616e74796b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'616e74796b69206920777a6f726e696374776f',_utf8mb4 X'416e74796b69206920777a6f726e696374776f' FROM categories
        WHERE reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f' AND slug=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'636572616d696b612d76696e74616765',_utf8mb4 X'636572616d696b612d76696e74616765',_utf8mb4 X'436572616d696b612076696e74616765',parent.id,4310,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'636572616d696b612076696e74616765',_utf8mb4 X'436572616d696b612076696e74616765' FROM categories
        WHERE reference_key=_utf8mb4 X'636572616d696b612d76696e74616765' AND slug=_utf8mb4 X'636572616d696b612d76696e74616765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'737a6b6c6f2d61727479737479637a6e65',_utf8mb4 X'737a6b6c6f2d61727479737479637a6e65',_utf8mb4 X'537a6bc5826f2061727479737479637a6e65',parent.id,4320,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737a6b6c6f2061727479737479637a6e65',_utf8mb4 X'537a6bc5826f2061727479737479637a6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'737a6b6c6f2d61727479737479637a6e65' AND slug=_utf8mb4 X'737a6b6c6f2d61727479737479637a6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d65626c652d7a616279746b6f7765',_utf8mb4 X'6d65626c652d7a616279746b6f7765',_utf8mb4 X'4d65626c65207a616279746b6f7765',parent.id,4330,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d65626c65207a616279746b6f7765',_utf8mb4 X'4d65626c65207a616279746b6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'6d65626c652d7a616279746b6f7765' AND slug=_utf8mb4 X'6d65626c652d7a616279746b6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706c616b6174792d692d67726166696b69',_utf8mb4 X'706c616b6174792d692d67726166696b69',_utf8mb4 X'506c616b61747920692067726166696b69',parent.id,4340,_utf8mb4 X'73746172',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706c616b61747920692067726166696b69',_utf8mb4 X'506c616b61747920692067726166696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'706c616b6174792d692d67726166696b69' AND slug=_utf8mb4 X'706c616b6174792d692d67726166696b69';

UPDATE categories SET reference_key=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961', sort_order=4350, icon=_utf8mb4 X'67726964', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961',_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961',_utf8mb4 X'4b7369c485c5bc6b692069206d756c74696d65646961',NULL,4350,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b7369617a6b692069206d756c74696d65646961',_utf8mb4 X'4b7369c485c5bc6b692069206d756c74696d65646961' FROM categories
        WHERE reference_key=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961' AND slug=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b7369617a6b69',_utf8mb4 X'6b7369617a6b69',_utf8mb4 X'4b7369c485c5bc6b69',parent.id,4360,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b7369617a6b69',_utf8mb4 X'4b7369c485c5bc6b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6b7369617a6b69' AND slug=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6974657261747572612d7069656b6e61',_utf8mb4 X'6c6974657261747572612d7069656b6e61',_utf8mb4 X'4c697465726174757261207069c4996b6e61',parent.id,4370,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c697465726174757261207069656b6e61',_utf8mb4 X'4c697465726174757261207069c4996b6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6974657261747572612d7069656b6e61' AND slug=_utf8mb4 X'6c6974657261747572612d7069656b6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6c6974657261747572612d66616b7475',_utf8mb4 X'6c6974657261747572612d66616b7475',_utf8mb4 X'4c6974657261747572612066616b7475',parent.id,4380,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6c6974657261747572612066616b7475',_utf8mb4 X'4c6974657261747572612066616b7475' FROM categories
        WHERE reference_key=_utf8mb4 X'6c6974657261747572612d66616b7475' AND slug=_utf8mb4 X'6c6974657261747572612d66616b7475';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f647265637a6e696b69',_utf8mb4 X'706f647265637a6e696b69',_utf8mb4 X'506f6472c499637a6e696b69',parent.id,4390,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f647265637a6e696b69',_utf8mb4 X'506f6472c499637a6e696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'706f647265637a6e696b69' AND slug=_utf8mb4 X'706f647265637a6e696b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706f7261646e696b69',_utf8mb4 X'706f7261646e696b69',_utf8mb4 X'506f7261646e696b69',parent.id,4400,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706f7261646e696b69',_utf8mb4 X'506f7261646e696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'706f7261646e696b69' AND slug=_utf8mb4 X'706f7261646e696b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f6d696b7379',_utf8mb4 X'6b6f6d696b7379',_utf8mb4 X'4b6f6d696b7379',parent.id,4410,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f6d696b7379',_utf8mb4 X'4b6f6d696b7379' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f6d696b7379' AND slug=_utf8mb4 X'6b6f6d696b7379';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e6f736e696b69',_utf8mb4 X'6e6f736e696b69',_utf8mb4 X'4e6fc59b6e696b69',parent.id,4420,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6b7369617a6b692d692d6d756c74696d65646961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e6f736e696b69',_utf8mb4 X'4e6fc59b6e696b69' FROM categories
        WHERE reference_key=_utf8mb4 X'6e6f736e696b69' AND slug=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706c7974792d77696e796c6f7765',_utf8mb4 X'706c7974792d77696e796c6f7765',_utf8mb4 X'50c5827974792077696e796c6f7765',parent.id,4430,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706c7974792077696e796c6f7765',_utf8mb4 X'50c5827974792077696e796c6f7765' FROM categories
        WHERE reference_key=_utf8mb4 X'706c7974792d77696e796c6f7765' AND slug=_utf8mb4 X'706c7974792d77696e796c6f7765';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'706c7974792d6364',_utf8mb4 X'706c7974792d6364',_utf8mb4 X'50c582797479204344',parent.id,4440,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'706c797479206364',_utf8mb4 X'50c582797479204344' FROM categories
        WHERE reference_key=_utf8mb4 X'706c7974792d6364' AND slug=_utf8mb4 X'706c7974792d6364';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'66696c6d792d6476642d692d626c752d726179',_utf8mb4 X'66696c6d792d6476642d692d626c752d726179',_utf8mb4 X'46696c6d7920445644206920426c752d726179',parent.id,4450,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'66696c6d7920647664206920626c7520726179',_utf8mb4 X'46696c6d7920445644206920426c752d726179' FROM categories
        WHERE reference_key=_utf8mb4 X'66696c6d792d6476642d692d626c752d726179' AND slug=_utf8mb4 X'66696c6d792d6476642d692d626c752d726179';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b61736574792d692d7461736d79',_utf8mb4 X'6b61736574792d692d7461736d79',_utf8mb4 X'4b61736574792069207461c59b6d79',parent.id,4460,_utf8mb4 X'67726964',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b61736574792069207461736d79',_utf8mb4 X'4b61736574792069207461c59b6d79' FROM categories
        WHERE reference_key=_utf8mb4 X'6b61736574792d692d7461736d79' AND slug=_utf8mb4 X'6b61736574792d692d7461736d79';

UPDATE categories SET reference_key=_utf8mb4 X'72656b6f647a69656c6f', sort_order=4470, icon=_utf8mb4 X'6865617274', ad_policy=_utf8mb4 X'616c6c6f776564'
                WHERE slug=_utf8mb4 X'72656b6f647a69656c6f' AND reference_key IS NULL AND parent_id IS NULL;

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'72656b6f647a69656c6f',_utf8mb4 X'72656b6f647a69656c6f',_utf8mb4 X'52c4996b6f647a6965c5826f',NULL,4470,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'72656b6f647a69656c6f',_utf8mb4 X'52c4996b6f647a6965c5826f' FROM categories
        WHERE reference_key=_utf8mb4 X'72656b6f647a69656c6f' AND slug=_utf8mb4 X'72656b6f647a69656c6f';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65',_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65',_utf8mb4 X'5779726f62792072c4996b6f647a69656c6e69637a65',parent.id,4480,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'72656b6f647a69656c6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779726f62792072656b6f647a69656c6e69637a65',_utf8mb4 X'5779726f62792072c4996b6f647a69656c6e69637a65' FROM categories
        WHERE reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65' AND slug=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'636572616d696b612d757a79746b6f7761',_utf8mb4 X'636572616d696b612d757a79746b6f7761',_utf8mb4 X'436572616d696b612075c5bc79746b6f7761',parent.id,4490,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'636572616d696b6120757a79746b6f7761',_utf8mb4 X'436572616d696b612075c5bc79746b6f7761' FROM categories
        WHERE reference_key=_utf8mb4 X'636572616d696b612d757a79746b6f7761' AND slug=_utf8mb4 X'636572616d696b612d757a79746b6f7761';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7779726f62792d7a2d647265776e61',_utf8mb4 X'7779726f62792d7a2d647265776e61',_utf8mb4 X'5779726f6279207a20647265776e61',parent.id,4500,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'7779726f6279207a20647265776e61',_utf8mb4 X'5779726f6279207a20647265776e61' FROM categories
        WHERE reference_key=_utf8mb4 X'7779726f62792d7a2d647265776e61' AND slug=_utf8mb4 X'7779726f62792d7a2d647265776e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'62697a7574657269612d7265637a6e69652d726f62696f6e61',_utf8mb4 X'62697a7574657269612d7265637a6e69652d726f62696f6e61',_utf8mb4 X'4269c5bc7574657269612072c499637a6e696520726f62696f6e61',parent.id,4510,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'62697a757465726961207265637a6e696520726f62696f6e61',_utf8mb4 X'4269c5bc7574657269612072c499637a6e696520726f62696f6e61' FROM categories
        WHERE reference_key=_utf8mb4 X'62697a7574657269612d7265637a6e69652d726f62696f6e61' AND slug=_utf8mb4 X'62697a7574657269612d7265637a6e69652d726f62696f6e61';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d616b72616d79',_utf8mb4 X'6d616b72616d79',_utf8mb4 X'4d616b72616d79',parent.id,4520,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d616b72616d79',_utf8mb4 X'4d616b72616d79' FROM categories
        WHERE reference_key=_utf8mb4 X'6d616b72616d79' AND slug=_utf8mb4 X'6d616b72616d79';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'7377696563652d7265637a6e69652d726f62696f6e65',_utf8mb4 X'7377696563652d7265637a6e69652d726f62696f6e65',_utf8mb4 X'c59a77696563652072c499637a6e696520726f62696f6e65',parent.id,4530,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'737769656365207265637a6e696520726f62696f6e65',_utf8mb4 X'c59a77696563652072c499637a6e696520726f62696f6e65' FROM categories
        WHERE reference_key=_utf8mb4 X'7377696563652d7265637a6e69652d726f62696f6e65' AND slug=_utf8mb4 X'7377696563652d7265637a6e69652d726f62696f6e65';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961',_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961',_utf8mb4 X'4d617465726961c582792069206e61727ac499647a6961',parent.id,4540,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'72656b6f647a69656c6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6174657269616c792069206e61727a65647a6961',_utf8mb4 X'4d617465726961c582792069206e61727ac499647a6961' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961' AND slug=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'776c6f637a6b692d692d6e696369',_utf8mb4 X'776c6f637a6b692d692d6e696369',_utf8mb4 X'57c582c3b3637a6b692069206e696369',parent.id,4550,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'776c6f637a6b692069206e696369',_utf8mb4 X'57c582c3b3637a6b692069206e696369' FROM categories
        WHERE reference_key=_utf8mb4 X'776c6f637a6b692d692d6e696369' AND slug=_utf8mb4 X'776c6f637a6b692d692d6e696369';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6b6f72616c696b692d692d706f6c66616272796b617479',_utf8mb4 X'6b6f72616c696b692d692d706f6c66616272796b617479',_utf8mb4 X'4b6f72616c696b6920692070c3b3c58266616272796b617479',parent.id,4560,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6b6f72616c696b69206920706f6c66616272796b617479',_utf8mb4 X'4b6f72616c696b6920692070c3b3c58266616272796b617479' FROM categories
        WHERE reference_key=_utf8mb4 X'6b6f72616c696b692d692d706f6c66616272796b617479' AND slug=_utf8mb4 X'6b6f72616c696b692d692d706f6c66616272796b617479';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6d6174657269616c792d646f2d737a79636961',_utf8mb4 X'6d6174657269616c792d646f2d737a79636961',_utf8mb4 X'4d617465726961c5827920646f20737a79636961',parent.id,4570,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6d6174657269616c7920646f20737a79636961',_utf8mb4 X'4d617465726961c5827920646f20737a79636961' FROM categories
        WHERE reference_key=_utf8mb4 X'6d6174657269616c792d646f2d737a79636961' AND slug=_utf8mb4 X'6d6174657269616c792d646f2d737a79636961';

INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT _utf8mb4 X'6e61727a65647a69612d6a7562696c6572736b6965',_utf8mb4 X'6e61727a65647a69612d6a7562696c6572736b6965',_utf8mb4 X'4e61727ac499647a6961206a7562696c6572736b6965',parent.id,4580,_utf8mb4 X'6865617274',_utf8mb4 X'616c6c6f776564' FROM categories AS parent WHERE parent.reference_key=_utf8mb4 X'6d6174657269616c792d692d6e61727a65647a6961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'category',id,_utf8mb4 X'6e61727a65647a6961206a7562696c6572736b6965',_utf8mb4 X'4e61727ac499647a6961206a7562696c6572736b6965' FROM categories
        WHERE reference_key=_utf8mb4 X'6e61727a65647a69612d6a7562696c6572736b6965' AND slug=_utf8mb4 X'6e61727a65647a69612d6a7562696c6572736b6965';

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'4d61726b692073616d6f63686f64c3b377','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'61756469',NULL,_utf8mb4 X'41756469',_utf8mb4 X'61756469',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'626d77',NULL,_utf8mb4 X'424d57',_utf8mb4 X'626d77',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6461636961',NULL,_utf8mb4 X'4461636961',_utf8mb4 X'6461636961',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'66696174',NULL,_utf8mb4 X'46696174',_utf8mb4 X'66696174',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'666f7264',NULL,_utf8mb4 X'466f7264',_utf8mb4 X'666f7264',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'686f6e6461',NULL,_utf8mb4 X'486f6e6461',_utf8mb4 X'686f6e6461',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6879756e646169',NULL,_utf8mb4 X'4879756e646169',_utf8mb4 X'6879756e646169',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6b6961',NULL,_utf8mb4 X'4b6961',_utf8mb4 X'6b6961',80);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6d617a6461',NULL,_utf8mb4 X'4d617a6461',_utf8mb4 X'6d617a6461',90);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6d65726365646573',NULL,_utf8mb4 X'4d657263656465732d42656e7a',_utf8mb4 X'6d657263656465732062656e7a',100);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6e697373616e',NULL,_utf8mb4 X'4e697373616e',_utf8mb4 X'6e697373616e',110);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'6f70656c',NULL,_utf8mb4 X'4f70656c',_utf8mb4 X'6f70656c',120);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'70657567656f74',NULL,_utf8mb4 X'50657567656f74',_utf8mb4 X'70657567656f74',130);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'72656e61756c74',NULL,_utf8mb4 X'52656e61756c74',_utf8mb4 X'72656e61756c74',140);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'736b6f6461',NULL,_utf8mb4 X'c5a06b6f6461',_utf8mb4 X'736b6f6461',150);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'746f796f7461',NULL,_utf8mb4 X'546f796f7461',_utf8mb4 X'746f796f7461',160);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'766f6c6b73776167656e',NULL,_utf8mb4 X'566f6c6b73776167656e',_utf8mb4 X'766f6c6b73776167656e',170);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d616b6573',_utf8mb4 X'766f6c766f',NULL,_utf8mb4 X'566f6c766f',_utf8mb4 X'766f6c766f',180);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'4d6f64656c652073616d6f63686f64c3b377','Redakcja Warszawa Usługi',_utf8mb4 X'6361722d6d616b6573');

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6133',_utf8mb4 X'61756469',_utf8mb4 X'4133',_utf8mb4 X'6133',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6134',_utf8mb4 X'61756469',_utf8mb4 X'4134',_utf8mb4 X'6134',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'7135',_utf8mb4 X'61756469',_utf8mb4 X'5135',_utf8mb4 X'7135',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'73657269612d33',_utf8mb4 X'626d77',_utf8mb4 X'53657269612033',_utf8mb4 X'73657269612033',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'73657269612d35',_utf8mb4 X'626d77',_utf8mb4 X'53657269612035',_utf8mb4 X'73657269612035',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'7833',_utf8mb4 X'626d77',_utf8mb4 X'5833',_utf8mb4 X'7833',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'647573746572',_utf8mb4 X'6461636961',_utf8mb4 X'447573746572',_utf8mb4 X'647573746572',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'73616e6465726f',_utf8mb4 X'6461636961',_utf8mb4 X'53616e6465726f',_utf8mb4 X'73616e6465726f',80);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'353030',_utf8mb4 X'66696174',_utf8mb4 X'353030',_utf8mb4 X'353030',90);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'70616e6461',_utf8mb4 X'66696174',_utf8mb4 X'50616e6461',_utf8mb4 X'70616e6461',100);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'666f637573',_utf8mb4 X'666f7264',_utf8mb4 X'466f637573',_utf8mb4 X'666f637573',110);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6b756761',_utf8mb4 X'666f7264',_utf8mb4 X'4b756761',_utf8mb4 X'6b756761',120);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6d6f6e64656f',_utf8mb4 X'666f7264',_utf8mb4 X'4d6f6e64656f',_utf8mb4 X'6d6f6e64656f',130);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6369766963',_utf8mb4 X'686f6e6461',_utf8mb4 X'4369766963',_utf8mb4 X'6369766963',140);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'63722d76',_utf8mb4 X'686f6e6461',_utf8mb4 X'43522d56',_utf8mb4 X'63722076',150);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'693330',_utf8mb4 X'6879756e646169',_utf8mb4 X'693330',_utf8mb4 X'693330',160);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'747563736f6e',_utf8mb4 X'6879756e646169',_utf8mb4 X'547563736f6e',_utf8mb4 X'747563736f6e',170);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'63656564',_utf8mb4 X'6b6961',_utf8mb4 X'43656564',_utf8mb4 X'63656564',180);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'73706f7274616765',_utf8mb4 X'6b6961',_utf8mb4 X'53706f7274616765',_utf8mb4 X'73706f7274616765',190);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'63782d35',_utf8mb4 X'6d617a6461',_utf8mb4 X'43582d35',_utf8mb4 X'63782035',200);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6d617a646133',_utf8mb4 X'6d617a6461',_utf8mb4 X'4d617a646133',_utf8mb4 X'6d617a646133',210);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6b6c6173612d61',_utf8mb4 X'6d65726365646573',_utf8mb4 X'4b6c6173612041',_utf8mb4 X'6b6c6173612061',220);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6b6c6173612d63',_utf8mb4 X'6d65726365646573',_utf8mb4 X'4b6c6173612043',_utf8mb4 X'6b6c6173612063',230);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'676c63',_utf8mb4 X'6d65726365646573',_utf8mb4 X'474c43',_utf8mb4 X'676c63',240);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6a756b65',_utf8mb4 X'6e697373616e',_utf8mb4 X'4a756b65',_utf8mb4 X'6a756b65',250);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'71617368716169',_utf8mb4 X'6e697373616e',_utf8mb4 X'51617368716169',_utf8mb4 X'71617368716169',260);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6173747261',_utf8mb4 X'6f70656c',_utf8mb4 X'4173747261',_utf8mb4 X'6173747261',270);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'636f727361',_utf8mb4 X'6f70656c',_utf8mb4 X'436f727361',_utf8mb4 X'636f727361',280);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'323038',_utf8mb4 X'70657567656f74',_utf8mb4 X'323038',_utf8mb4 X'323038',290);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'333038',_utf8mb4 X'70657567656f74',_utf8mb4 X'333038',_utf8mb4 X'333038',300);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'33303038',_utf8mb4 X'70657567656f74',_utf8mb4 X'33303038',_utf8mb4 X'33303038',310);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'636c696f',_utf8mb4 X'72656e61756c74',_utf8mb4 X'436c696f',_utf8mb4 X'636c696f',320);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6d6567616e65',_utf8mb4 X'72656e61756c74',_utf8mb4 X'4dc3a967616e65',_utf8mb4 X'6d6567616e65',330);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6661626961',_utf8mb4 X'736b6f6461',_utf8mb4 X'4661626961',_utf8mb4 X'6661626961',340);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6f637461766961',_utf8mb4 X'736b6f6461',_utf8mb4 X'4f637461766961',_utf8mb4 X'6f637461766961',350);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'737570657262',_utf8mb4 X'736b6f6461',_utf8mb4 X'537570657262',_utf8mb4 X'737570657262',360);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'6179676f',_utf8mb4 X'746f796f7461',_utf8mb4 X'4179676f',_utf8mb4 X'6179676f',370);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'636f726f6c6c61',_utf8mb4 X'746f796f7461',_utf8mb4 X'436f726f6c6c61',_utf8mb4 X'636f726f6c6c61',380);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'72617634',_utf8mb4 X'746f796f7461',_utf8mb4 X'52415634',_utf8mb4 X'72617634',390);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'7961726973',_utf8mb4 X'746f796f7461',_utf8mb4 X'5961726973',_utf8mb4 X'7961726973',400);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'676f6c66',_utf8mb4 X'766f6c6b73776167656e',_utf8mb4 X'476f6c66',_utf8mb4 X'676f6c66',410);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'706173736174',_utf8mb4 X'766f6c6b73776167656e',_utf8mb4 X'506173736174',_utf8mb4 X'706173736174',420);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'706f6c6f',_utf8mb4 X'766f6c6b73776167656e',_utf8mb4 X'506f6c6f',_utf8mb4 X'706f6c6f',430);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'74696775616e',_utf8mb4 X'766f6c6b73776167656e',_utf8mb4 X'54696775616e',_utf8mb4 X'74696775616e',440);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'78633430',_utf8mb4 X'766f6c766f',_utf8mb4 X'58433430',_utf8mb4 X'78633430',450);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d6d6f64656c73',_utf8mb4 X'78633630',_utf8mb4 X'766f6c766f',_utf8mb4 X'58433630',_utf8mb4 X'78633630',460);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'47656e657261636a652077796272616e796368206d6f64656c69','Redakcja Warszawa Usługi',_utf8mb4 X'6361722d6d6f64656c73');

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'61342d6238',_utf8mb4 X'6134',_utf8mb4 X'4238',_utf8mb4 X'6238',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'61342d6239',_utf8mb4 X'6134',_utf8mb4 X'4239',_utf8mb4 X'6239',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'332d663330',_utf8mb4 X'73657269612d33',_utf8mb4 X'4633302f463331',_utf8mb4 X'66333020663331',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'332d673230',_utf8mb4 X'73657269612d33',_utf8mb4 X'4732302f473231',_utf8mb4 X'67323020673231',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'636f726f6c6c612d653132',_utf8mb4 X'636f726f6c6c61',_utf8mb4 X'45313230',_utf8mb4 X'65313230',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'636f726f6c6c612d653135',_utf8mb4 X'636f726f6c6c61',_utf8mb4 X'45313530',_utf8mb4 X'65313530',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'636f726f6c6c612d653231',_utf8mb4 X'636f726f6c6c61',_utf8mb4 X'45323130',_utf8mb4 X'65323130',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'676f6c662d37',_utf8mb4 X'676f6c66',_utf8mb4 X'476f6c6620564949',_utf8mb4 X'676f6c6620766969',80);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'676f6c662d38',_utf8mb4 X'676f6c66',_utf8mb4 X'476f6c662056494949',_utf8mb4 X'676f6c662076696969',90);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'6f6374617669612d33',_utf8mb4 X'6f637461766961',_utf8mb4 X'4f63746176696120494949',_utf8mb4 X'6f63746176696120696969',100);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d67656e65726174696f6e73',_utf8mb4 X'6f6374617669612d34',_utf8mb4 X'6f637461766961',_utf8mb4 X'4f637461766961204956',_utf8mb4 X'6f637461766961206976',110);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'526f647a616a652070616c697761','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'706574726f6c',NULL,_utf8mb4 X'42656e7a796e61',_utf8mb4 X'62656e7a796e61',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'64696573656c',NULL,_utf8mb4 X'44696573656c',_utf8mb4 X'64696573656c',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'656c656374726963',NULL,_utf8mb4 X'456c656b747279637a6e79',_utf8mb4 X'656c656b747279637a6e79',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'687962726964',NULL,_utf8mb4 X'48796272796461',_utf8mb4 X'68796272796461',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'6c7067',NULL,_utf8mb4 X'4c5047',_utf8mb4 X'6c7067',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'70686576',NULL,_utf8mb4 X'4879627279646120706c75672d696e',_utf8mb4 X'6879627279646120706c756720696e',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6675656c73',_utf8mb4 X'687964726f67656e',NULL,_utf8mb4 X'576f64c3b372',_utf8mb4 X'776f646f72',70);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'67656172626f786573',_utf8mb4 X'536b727a796e69652062696567c3b377','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'67656172626f786573',_utf8mb4 X'6d616e75616c',NULL,_utf8mb4 X'4d616e75616c6e61',_utf8mb4 X'6d616e75616c6e61',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'67656172626f786573',_utf8mb4 X'6175746f6d61746963',NULL,_utf8mb4 X'4175746f6d617479637a6e61',_utf8mb4 X'6175746f6d617479637a6e61',20);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'4e6164776f7a6961','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'736564616e',NULL,_utf8mb4 X'536564616e',_utf8mb4 X'736564616e',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'68617463686261636b',NULL,_utf8mb4 X'48617463686261636b',_utf8mb4 X'68617463686261636b',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'7761676f6e',NULL,_utf8mb4 X'4b6f6d6269',_utf8mb4 X'6b6f6d6269',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'737576',NULL,_utf8mb4 X'535556',_utf8mb4 X'737576',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'636f757065',NULL,_utf8mb4 X'436f7570c3a9',_utf8mb4 X'636f757065',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'76616e',NULL,_utf8mb4 X'56616e',_utf8mb4 X'76616e',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'63616272696f',NULL,_utf8mb4 X'4b616272696f6c6574',_utf8mb4 X'6b616272696f6c6574',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6361722d626f64696573',_utf8mb4 X'7069636b7570',NULL,_utf8mb4 X'5069636b2d7570',_utf8mb4 X'7069636b207570',80);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'526f647a616a65206e6965727563686f6d6fc59b6369','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'666c6174',NULL,_utf8mb4 X'4d6965737a6b616e6965',_utf8mb4 X'6d6965737a6b616e6965',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'686f757365',NULL,_utf8mb4 X'446f6d',_utf8mb4 X'646f6d',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'6c616e64',NULL,_utf8mb4 X'447a6961c5826b61',_utf8mb4 X'647a69616c6b61',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'6f6666696365',NULL,_utf8mb4 X'4c6f6b616c',_utf8mb4 X'6c6f6b616c',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'77617265686f757365',NULL,_utf8mb4 X'4d6167617a796e',_utf8mb4 X'6d6167617a796e',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d7479706573',_utf8mb4 X'676172616765',NULL,_utf8mb4 X'47617261c5bc',_utf8mb4 X'676172617a',60);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'526f647a616a65207a616275646f7779','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'626c6f636b',NULL,_utf8mb4 X'426c6f6b',_utf8mb4 X'626c6f6b',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'74656e656d656e74',NULL,_utf8mb4 X'4b616d69656e696361',_utf8mb4 X'6b616d69656e696361',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'61706172746d656e74',NULL,_utf8mb4 X'4170617274616d656e746f77696563',_utf8mb4 X'6170617274616d656e746f77696563',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'6465746163686564',NULL,_utf8mb4 X'576f6c6e6f73746f6ac4856379',_utf8mb4 X'776f6c6e6f73746f6a616379',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'74657272616365',NULL,_utf8mb4 X'537a657265676f7779',_utf8mb4 X'737a657265676f7779',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6275696c64696e672d7479706573',_utf8mb4 X'73656d69',NULL,_utf8mb4 X'426c69c5ba6e69616b',_utf8mb4 X'626c697a6e69616b',60);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'7061726b696e672d7479706573',_utf8mb4 X'526f647a616a65207061726b696e6775','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'7061726b696e672d7479706573',_utf8mb4 X'737472656574',NULL,_utf8mb4 X'556c696361',_utf8mb4 X'756c696361',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'7061726b696e672d7479706573',_utf8mb4 X'79617264',NULL,_utf8mb4 X'4e617a69656d6e79',_utf8mb4 X'6e617a69656d6e79',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'7061726b696e672d7479706573',_utf8mb4 X'676172616765',NULL,_utf8mb4 X'47617261c5bc',_utf8mb4 X'676172617a',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'7061726b696e672d7479706573',_utf8mb4 X'636f7665726564',NULL,_utf8mb4 X'506f647a69656d6e79',_utf8mb4 X'706f647a69656d6e79',40);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'c5b972c3b364c58261206f67727a6577616e6961','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'63697479',NULL,_utf8mb4 X'4d69656a736b6965',_utf8mb4 X'6d69656a736b6965',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'676173',NULL,_utf8mb4 X'47617a6f7765',_utf8mb4 X'67617a6f7765',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'656c656374726963',NULL,_utf8mb4 X'456c656b747279637a6e65',_utf8mb4 X'656c656b747279637a6e65',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'70756d70',NULL,_utf8mb4 X'506f6d70612063696570c58261',_utf8mb4 X'706f6d706120636965706c61',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'68656174696e672d7479706573',_utf8mb4 X'736f6c6964',NULL,_utf8mb4 X'50616c69776f20737461c58265',_utf8mb4 X'70616c69776f207374616c65',50);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'5779706f7361c5bc656e6965206e6965727563686f6d6fc59b6369','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'656c657661746f72',NULL,_utf8mb4 X'57696e6461',_utf8mb4 X'77696e6461',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'6675726e6973686564',NULL,_utf8mb4 X'556d65626c6f77616e65',_utf8mb4 X'756d65626c6f77616e65',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'6b69746368656e',NULL,_utf8mb4 X'5779706f7361c5bc6f6e61206b7563686e6961',_utf8mb4 X'7779706f73617a6f6e61206b7563686e6961',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'6163',NULL,_utf8mb4 X'4b6c696d6174797a61636a61',_utf8mb4 X'6b6c696d6174797a61636a61',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'63656c6c6172',NULL,_utf8mb4 X'5069776e696361',_utf8mb4 X'7069776e696361',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f70657274792d65717569706d656e74',_utf8mb4 X'616363657373',NULL,_utf8mb4 X'446f7374c499702062657a207363686f64c3b377',_utf8mb4 X'646f737465702062657a207363686f646f77',60);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'526f647a616a6520756dc3b377','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'656d706c6f796d656e74',NULL,_utf8mb4 X'556d6f7761206f2070726163c499',_utf8mb4 X'756d6f7761206f207072616365',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'636f6e7472616374',NULL,_utf8mb4 X'556d6f7761207a6c6563656e6961',_utf8mb4 X'756d6f7761207a6c6563656e6961',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'623262',NULL,_utf8mb4 X'423242',_utf8mb4 X'623262',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'696e7465726e73686970',NULL,_utf8mb4 X'537461c5bc',_utf8mb4 X'7374617a',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636f6e747261637473',_utf8mb4 X'6f74686572',NULL,_utf8mb4 X'496e6e61',_utf8mb4 X'696e6e61',50);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'776f726b2d6d6f646573',_utf8mb4 X'5472796279207072616379','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d6d6f646573',_utf8mb4 X'6f6e73697465',NULL,_utf8mb4 X'537461636a6f6e61726e61',_utf8mb4 X'737461636a6f6e61726e61',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d6d6f646573',_utf8mb4 X'72656d6f7465',NULL,_utf8mb4 X'5a64616c6e61',_utf8mb4 X'7a64616c6e61',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d6d6f646573',_utf8mb4 X'687962726964',NULL,_utf8mb4 X'4879627279646f7761',_utf8mb4 X'6879627279646f7761',30);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'4272616ec5bc65','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'6275696c64696e67',NULL,_utf8mb4 X'4275646f776e696374776f',_utf8mb4 X'6275646f776e696374776f',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'73657276696365',NULL,_utf8mb4 X'5573c582756769',_utf8mb4 X'75736c756769',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'6974',NULL,_utf8mb4 X'4954',_utf8mb4 X'6974',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'6c6f67697374696373',NULL,_utf8mb4 X'4c6f67697374796b61',_utf8mb4 X'6c6f67697374796b61',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'72657461696c',NULL,_utf8mb4 X'48616e64656c',_utf8mb4 X'68616e64656c',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'6865616c7468',NULL,_utf8mb4 X'4f6368726f6e61207a64726f776961',_utf8mb4 X'6f6368726f6e61207a64726f776961',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'696e647573747279',NULL,_utf8mb4 X'50726f64756b636a61',_utf8mb4 X'70726f64756b636a61',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'776f726b2d696e6475737472696573',_utf8mb4 X'656475636174696f6e',NULL,_utf8mb4 X'4564756b61636a61',_utf8mb4 X'6564756b61636a61',80);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'526f7a6c69637a656e6961207573c5827567','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'686f7572',NULL,_utf8mb4 X'5a6120676f647a696ec499',_utf8mb4 X'7a6120676f647a696e65',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'6a6f62',NULL,_utf8mb4 X'5a61207265616c697a61636ac499',_utf8mb4 X'7a61207265616c697a61636a65',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'6d32',NULL,_utf8mb4 X'5a61206d657472206b7761647261746f7779',_utf8mb4 X'7a61206d657472206b7761647261746f7779',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'71756f7465',NULL,_utf8mb4 X'577963656e6120696e647977696475616c6e61',_utf8mb4 X'777963656e6120696e647977696475616c6e61',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d62696c6c696e67',_utf8mb4 X'737562736372697074696f6e',NULL,_utf8mb4 X'41626f6e616d656e74',_utf8mb4 X'61626f6e616d656e74',50);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'736572766963652d6172656173',_utf8mb4 X'4f62737a6172792077796b6f6e616e6961','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d6172656173',_utf8mb4 X'63697479',NULL,_utf8mb4 X'576172737a617761',_utf8mb4 X'776172737a617761',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d6172656173',_utf8mb4 X'726567696f6e616c',NULL,_utf8mb4 X'4f6b6f6c696365',_utf8mb4 X'6f6b6f6c696365',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d6172656173',_utf8mb4 X'72656d6f7465',NULL,_utf8mb4 X'5a64616c6e6965',_utf8mb4 X'7a64616c6e6965',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'736572766963652d6172656173',_utf8mb4 X'6f6e73697465',NULL,_utf8mb4 X'552077796b6f6e61776379',_utf8mb4 X'752077796b6f6e61776379',40);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'4d61726b6920656c656b74726f6e696b69','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'6170706c65',NULL,_utf8mb4 X'4170706c65',_utf8mb4 X'6170706c65',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'61737573',NULL,_utf8mb4 X'41535553',_utf8mb4 X'61737573',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'61636572',NULL,_utf8mb4 X'41636572',_utf8mb4 X'61636572',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'63616e6f6e',NULL,_utf8mb4 X'43616e6f6e',_utf8mb4 X'63616e6f6e',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'64656c6c',NULL,_utf8mb4 X'44656c6c',_utf8mb4 X'64656c6c',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'6870',NULL,_utf8mb4 X'4850',_utf8mb4 X'6870',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'6c656e6f766f',NULL,_utf8mb4 X'4c656e6f766f',_utf8mb4 X'6c656e6f766f',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'6c67',NULL,_utf8mb4 X'4c47',_utf8mb4 X'6c67',80);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'6e696b6f6e',NULL,_utf8mb4 X'4e696b6f6e',_utf8mb4 X'6e696b6f6e',90);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'70616e61736f6e6963',NULL,_utf8mb4 X'50616e61736f6e6963',_utf8mb4 X'70616e61736f6e6963',100);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'7068696c697073',NULL,_utf8mb4 X'5068696c697073',_utf8mb4 X'7068696c697073',110);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'73616d73756e67',NULL,_utf8mb4 X'53616d73756e67',_utf8mb4 X'73616d73756e67',120);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'736f6e79',NULL,_utf8mb4 X'536f6e79',_utf8mb4 X'736f6e79',130);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'656c656374726f6e6963732d6272616e6473',_utf8mb4 X'7869616f6d69',NULL,_utf8mb4 X'5869616f6d69',_utf8mb4 X'7869616f6d69',140);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'4d617465726961c58279','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'776f6f64',NULL,_utf8mb4 X'447265776e6f',_utf8mb4 X'647265776e6f',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'6d6574616c',NULL,_utf8mb4 X'4d6574616c',_utf8mb4 X'6d6574616c',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'676c617373',NULL,_utf8mb4 X'537a6bc5826f',_utf8mb4 X'737a6b6c6f',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'636f74746f6e',NULL,_utf8mb4 X'42617765c5826e61',_utf8mb4 X'626177656c6e61',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'706c6173746963',NULL,_utf8mb4 X'54776f727a79776f',_utf8mb4 X'74776f727a79776f',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'73746f6e65',NULL,_utf8mb4 X'4b616d6965c584',_utf8mb4 X'6b616d69656e',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'636572616d6963',NULL,_utf8mb4 X'436572616d696b61',_utf8mb4 X'636572616d696b61',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'6c656174686572',NULL,_utf8mb4 X'536bc3b37261',_utf8mb4 X'736b6f7261',80);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'6d6174657269616c73',_utf8mb4 X'636f6d706f73697465',NULL,_utf8mb4 X'4b6f6d706f7a7974',_utf8mb4 X'6b6f6d706f7a7974',90);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'526f7a6d69617279206f647a6965c5bc79','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'7873',NULL,_utf8mb4 X'5853',_utf8mb4 X'7873',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'73',NULL,_utf8mb4 X'53',_utf8mb4 X'73',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'6d',NULL,_utf8mb4 X'4d',_utf8mb4 X'6d',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'6c',NULL,_utf8mb4 X'4c',_utf8mb4 X'6c',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'786c',NULL,_utf8mb4 X'584c',_utf8mb4 X'786c',50);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'78786c',NULL,_utf8mb4 X'58584c',_utf8mb4 X'78786c',60);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'7878786c',NULL,_utf8mb4 X'33584c',_utf8mb4 X'33786c',70);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'636c6f7468696e672d73697a6573',_utf8mb4 X'756e6976657273616c',NULL,_utf8mb4 X'556e6977657273616c6e79',_utf8mb4 X'756e6977657273616c6e79',80);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'70726f647563742d636f6e646974696f6e73',_utf8mb4 X'5374616e2070726f64756b74c3b377','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f647563742d636f6e646974696f6e73',_utf8mb4 X'6e6577',NULL,_utf8mb4 X'4e6f7779',_utf8mb4 X'6e6f7779',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f647563742d636f6e646974696f6e73',_utf8mb4 X'75736564',NULL,_utf8mb4 X'55c5bc7977616e79',_utf8mb4 X'757a7977616e79',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f647563742d636f6e646974696f6e73',_utf8mb4 X'7265667572626973686564',NULL,_utf8mb4 X'4f646e6f77696f6e79',_utf8mb4 X'6f646e6f77696f6e79',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'70726f647563742d636f6e646974696f6e73',_utf8mb4 X'64616d61676564',NULL,_utf8mb4 X'55737a6b6f647a6f6e79',_utf8mb4 X'75737a6b6f647a6f6e79',40);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'64696d656e73696f6e73',_utf8mb4 X'4a65646e6f73746b692064c58275676fc59b6369','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64696d656e73696f6e73',_utf8mb4 X'6d6d',NULL,_utf8mb4 X'6d6d',_utf8mb4 X'6d6d',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64696d656e73696f6e73',_utf8mb4 X'636d',NULL,_utf8mb4 X'636d',_utf8mb4 X'636d',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64696d656e73696f6e73',_utf8mb4 X'6d',NULL,_utf8mb4 X'6d',_utf8mb4 X'6d',30);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'4772757079206f6462696f7263c3b377','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'6368696c64',NULL,_utf8mb4 X'447a69656369',_utf8mb4 X'647a69656369',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'796f757468',NULL,_utf8mb4 X'4dc5826f647a6965c5bc',_utf8mb4 X'6d6c6f647a69657a',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'6164756c74',NULL,_utf8mb4 X'446f726fc59b6c69',_utf8mb4 X'646f726f736c69',30);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'73656e696f72',NULL,_utf8mb4 X'53656e696f727a79',_utf8mb4 X'73656e696f727a79',40);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'616c6c',NULL,_utf8mb4 X'57737a7973746b6965206772757079',_utf8mb4 X'77737a7973746b6965206772757079',50);

INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES (_utf8mb4 X'64656c6976657279',_utf8mb4 X'4f646269c3b372206920646f7374617761','Redakcja Warszawa Usługi',NULL);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64656c6976657279',_utf8mb4 X'7069636b7570',NULL,_utf8mb4 X'4f646269c3b372206f736f6269737479',_utf8mb4 X'6f6462696f72206f736f6269737479',10);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64656c6976657279',_utf8mb4 X'6c6f63616c',NULL,_utf8mb4 X'446f7374617761206c6f6b616c6e61',_utf8mb4 X'646f7374617761206c6f6b616c6e61',20);

INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES (_utf8mb4 X'64656c6976657279',_utf8mb4 X'736869706d656e74',NULL,_utf8mb4 X'57797379c5826b61',_utf8mb4 X'777973796c6b61',30);

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'76656869636c655f6d616b65',_utf8mb4 X'4d61726b61',_utf8mb4 X'7b226964223a226272616e64222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a747275652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'6361722d6d616b6573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'76656869636c655f6d616b65',501 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'76656869636c655f6d6f64656c',_utf8mb4 X'4d6f64656c',_utf8mb4 X'7b226964223a226d6f64656c222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a747275652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a226272616e64227d',_utf8mb4 X'6361722d6d6f64656c73');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'76656869636c655f6d6f64656c',502 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'76656869636c655f67656e65726174696f6e',_utf8mb4 X'47656e657261636a61',_utf8mb4 X'7b226964223a2267656e65726174696f6e222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a226d6f64656c227d',_utf8mb4 X'6361722d67656e65726174696f6e73');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'76656869636c655f67656e65726174696f6e',503 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656e67696e655f6361706163697479',_utf8mb4 X'506f6a656d6e6fc59bc4872073696c6e696b61',_utf8mb4 X'7b226964223a22656e67696e655f6361706163697479222c2274797065223a22696e7465676572222c22756e6974223a22636dc2b3222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a32353030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656e67696e655f6361706163697479',504 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626f64795f7374796c65',_utf8mb4 X'526f647a616a206e6164776f7a6961',_utf8mb4 X'7b226964223a22626f64795f7374796c65222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'6361722d626f64696573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626f64795f7374796c65',505 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'76696e5f617661696c61626c65',_utf8mb4 X'4e756d65722056494e206e6120c5bc79637a656e6965',_utf8mb4 X'7b226964223a2276696e5f617661696c61626c65222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'76696e5f617661696c61626c65',506 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'646f6f7273',_utf8mb4 X'4c69637a62612064727a7769',_utf8mb4 X'7b226964223a22646f6f7273222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a322c226d6178223a387d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'646f6f7273',507 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7365617473',_utf8mb4 X'4c69637a6261206d69656a7363',_utf8mb4 X'7b226964223a227365617473222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a38307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7365617473',508 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66697273745f726567697374726174696f6e',_utf8mb4 X'5069657277737a612072656a6573747261636a61',_utf8mb4 X'7b226964223a2266697273745f726567697374726174696f6e222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66697273745f726567697374726174696f6e',509 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696e7370656374696f6e5f76616c6964',_utf8mb4 X'5761c5bc6e792070727a65676cc48564',_utf8mb4 X'7b226964223a22696e7370656374696f6e5f76616c6964222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696e7370656374696f6e5f76616c6964',510 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f6479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656c6563747269635f72616e6765',_utf8mb4 X'5a617369c4996720656c656b747279637a6e79',_utf8mb4 X'7b226964223a22656c6563747269635f72616e6765222c2274797065223a22696e7465676572222c22756e6974223a226b6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a323030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656c6563747269635f72616e6765',511 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d6f736f626f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6472697665',_utf8mb4 X'4e6170c49964',_utf8mb4 X'7b226964223a226472697665222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2266726f6e74223a2250727a65646e69222c2272656172223a2254796c6e79222c22617764223a2234c39734227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6472697665',512 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d6f736f626f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7061796c6f61645f6b67',_utf8mb4 X'c58161646f776e6fc59bc487',_utf8mb4 X'7b226964223a227061796c6f61645f6b67222c2274797065223a22696e7465676572222c22756e6974223a226b67222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a34303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7061796c6f61645f6b67',513 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d646f73746177637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636172676f5f766f6c756d65',_utf8mb4 X'4f626ac499746fc59bc48720c58261646f776e69',_utf8mb4 X'7b226964223a22636172676f5f766f6c756d65222c2274797065223a22646563696d616c222c22756e6974223a226dc2b3222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3230307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636172676f5f766f6c756d65',514 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d646f73746177637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'67726f73735f76656869636c655f776569676874',_utf8mb4 X'446f7075737a637a616c6e61206d617361206361c5826b6f77697461',_utf8mb4 X'7b226964223a2267726f73735f76656869636c655f776569676874222c2274797065223a22696e7465676572222c22756e6974223a226b67222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a3130302c226d6178223a37303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'67726f73735f76656869636c655f776569676874',515 FROM categories WHERE reference_key=_utf8mb4 X'73616d6f63686f64792d6369657a61726f7765';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656e67696e655f6361706163697479',515 FROM categories WHERE reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6963656e73655f63617465676f7279',_utf8mb4 X'4b617465676f726961207072617761206a617a6479',_utf8mb4 X'7b226964223a226c6963656e73655f63617465676f7279222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22616d223a22414d222c226131223a224131222c226132223a224132222c2261223a2241222c2262223a2242227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6963656e73655f63617465676f7279',516 FROM categories WHERE reference_key=_utf8mb4 X'6a65646e6f736c6164792d692d7175616479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706172745f6e756d626572',_utf8mb4 X'4e756d657220637ac499c59b6369',_utf8mb4 X'7b226964223a22706172745f6e756d626572222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a38307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706172745f6e756d626572',517 FROM categories WHERE reference_key=_utf8mb4 X'637a657363692d692d7779706f73617a656e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'72696d5f6469616d65746572',_utf8mb4 X'c59a7265646e696361206f6272c499637a79',_utf8mb4 X'7b226964223a2272696d5f6469616d65746572222c2274797065223a22696e7465676572222c22756e6974223a2263616c222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a382c226d6178223a33357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'72696d5f6469616d65746572',518 FROM categories WHERE reference_key=_utf8mb4 X'6f706f6e792d692d66656c6769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746972655f7769647468',_utf8mb4 X'537a65726f6b6fc59bc487206f706f6e79',_utf8mb4 X'7b226964223a22746972655f7769647468222c2274797065223a22696e7465676572222c22756e6974223a226d6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a38352c226d6178223a3530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746972655f7769647468',519 FROM categories WHERE reference_key=_utf8mb4 X'6f706f6e792d692d66656c6769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746972655f617370656374',_utf8mb4 X'50726f66696c206f706f6e79',_utf8mb4 X'7b226964223a22746972655f617370656374222c2274797065223a22696e7465676572222c22756e6974223a2225222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a32302c226d6178223a39357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746972655f617370656374',520 FROM categories WHERE reference_key=_utf8mb4 X'6f706f6e792d692d66656c6769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746972655f736561736f6e',_utf8mb4 X'53657a6f6e206f706f6e79',_utf8mb4 X'7b226964223a22746972655f736561736f6e222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2273756d6d6572223a224c65746e6961222c2277696e746572223a225a696d6f7761222c22616c6c223a224361c5826f726f637a6e61227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746972655f736561736f6e',521 FROM categories WHERE reference_key=_utf8mb4 X'6f706f6e792d692d66656c6769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626572746873',_utf8mb4 X'4d69656a73636120646f207370616e6961',_utf8mb4 X'7b226964223a22626572746873222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a31367d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626572746873',522 FROM categories WHERE reference_key=_utf8mb4 X'6b616d70657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f70657274795f68656174696e67',_utf8mb4 X'4f67727a6577616e6965',_utf8mb4 X'7b226964223a2270726f70657274795f68656174696e67222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'68656174696e672d7479706573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f70657274795f68656174696e67',523 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f70657274795f65717569706d656e74',_utf8mb4 X'5779706f7361c5bc656e6965',_utf8mb4 X'7b226964223a2270726f70657274795f65717569706d656e74222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'70726f70657274792d65717569706d656e74');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f70657274795f65717569706d656e74',524 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f70657274795f7061726b696e67',_utf8mb4 X'5061726b696e67',_utf8mb4 X'7b226964223a2270726f70657274795f7061726b696e67222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'7061726b696e672d7479706573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f70657274795f7061726b696e67',525 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f70657274795f737472756374757265',_utf8mb4 X'54797020627564796e6b75',_utf8mb4 X'7b226964223a2270726f70657274795f737472756374757265222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'6275696c64696e672d7479706573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f70657274795f737472756374757265',526 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f736369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'62616c636f6e79',_utf8mb4 X'42616c6b6f6e206c7562207461726173',_utf8mb4 X'7b226964223a2262616c636f6e79222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'62616c636f6e79',527 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746f74616c5f666c6f6f7273',_utf8mb4 X'4c69637a6261206b6f6e6479676e61636a69',_utf8mb4 X'7b226964223a22746f74616c5f666c6f6f7273222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a38307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746f74616c5f666c6f6f7273',528 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'63656c6c6172',_utf8mb4 X'5069776e69636120772063656e6965',_utf8mb4 X'7b226964223a2263656c6c6172222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'63656c6c6172',529 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6465706f736974',_utf8mb4 X'4b6175636a61',_utf8mb4 X'7b226964223a226465706f736974222c2274797065223a226d6f6e6579222c22756e6974223a22504c4e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3130303030303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6465706f736974',530 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c656173655f6d6f6e746873',_utf8mb4 X'4d696e696d616c6e79206f6b726573206e616a6d75',_utf8mb4 X'7b226964223a226c656173655f6d6f6e746873222c2274797065223a22696e7465676572222c22756e6974223a226d6965732e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3132307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c656173655f6d6f6e746873',531 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'616e696d616c735f6163636570746564',_utf8mb4 X'5a676f6461206e61207a776965727ac4997461',_utf8mb4 X'7b226964223a22616e696d616c735f6163636570746564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'616e696d616c735f6163636570746564',532 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'617661696c61626c655f73696e6365',_utf8mb4 X'446f7374c499706e65206f64',_utf8mb4 X'7b226964223a22617661696c61626c655f73696e6365222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'617661696c61626c655f73696e6365',533 FROM categories WHERE reference_key=_utf8mb4 X'6d6965737a6b616e69612d6e612d77796e616a656d';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706c6f745f61726561',_utf8mb4 X'506f776965727a63686e696120647a6961c5826b69',_utf8mb4 X'7b226964223a22706c6f745f61726561222c2274797065223a22646563696d616c222c22756e6974223a226dc2b2222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a313030303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706c6f745f61726561',534 FROM categories WHERE reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6275696c64696e675f6d6174657269616c',_utf8mb4 X'4d617465726961c582206b6f6e737472756b63796a6e79',_utf8mb4 X'7b226964223a226275696c64696e675f6d6174657269616c222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'6d6174657269616c73');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6275696c64696e675f6d6174657269616c',535 FROM categories WHERE reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'67617264656e',_utf8mb4 X'4f6772c3b364',_utf8mb4 X'7b226964223a2267617264656e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'67617264656e',536 FROM categories WHERE reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'686561745f70756d70',_utf8mb4 X'506f6d70612063696570c58261',_utf8mb4 X'7b226964223a22686561745f70756d70222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'686561745f70756d70',537 FROM categories WHERE reference_key=_utf8mb4 X'646f6d79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6163636573735f726f6164',_utf8mb4 X'446f6a617a64',_utf8mb4 X'7b226964223a226163636573735f726f6164222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b227061766564223a225574776172647a6f6e79222c2264697274223a224772756e746f7779222c2270726976617465223a225072797761746e79227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6163636573735f726f6164',538 FROM categories WHERE reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7574696c6974696573',_utf8mb4 X'4d65646961206e6120647a6961c5826365',_utf8mb4 X'7b226964223a227574696c6974696573222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22706f776572223a225072c48564222c227761746572223a22576f6461222c22676173223a2247617a222c227365776572223a224b616e616c697a61636a61222c226e6574776f726b223a22496e7465726e6574227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7574696c6974696573',539 FROM categories WHERE reference_key=_utf8mb4 X'647a69616c6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6d6d65726369616c5f707572706f7365',_utf8mb4 X'50727a657a6e61637a656e6965',_utf8mb4 X'7b226964223a22636f6d6d65726369616c5f707572706f7365222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226f6666696365223a22426975726f222c2272657461696c223a2248616e64656c222c22666f6f64223a2247617374726f6e6f6d6961222c2273746f72616765223a224d6167617a796e222c2273657276696365223a225573c582756769227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6d6d65726369616c5f707572706f7365',540 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61636365737369626c655f656e747279',_utf8mb4 X'57656ac59b6369652062657a207363686f64c3b377',_utf8mb4 X'7b226964223a2261636365737369626c655f656e747279222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61636365737369626c655f656e747279',541 FROM categories WHERE reference_key=_utf8mb4 X'6e6965727563686f6d6f7363692d6b6f6d657263796a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'68616c6c5f686569676874',_utf8mb4 X'5779736f6b6fc59bc4872068616c69',_utf8mb4 X'7b226964223a2268616c6c5f686569676874222c2274797065223a22646563696d616c222c22756e6974223a226d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a34357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'68616c6c5f686569676874',542 FROM categories WHERE reference_key=_utf8mb4 X'6d6167617a796e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'76656869636c655f686569676874',_utf8mb4 X'4c696d6974207779736f6b6fc59b636920706f6a617a6475',_utf8mb4 X'7b226964223a2276656869636c655f686569676874222c2274797065223a22646563696d616c222c22756e6974223a226d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a367d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'76656869636c655f686569676874',543 FROM categories WHERE reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656c6563747269635f636861726765',_utf8mb4 X'c58161646f77616e696520706f6a617a6475',_utf8mb4 X'7b226964223a22656c6563747269635f636861726765222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656c6563747269635f636861726765',544 FROM categories WHERE reference_key=_utf8mb4 X'676172617a652d692d6d69656a7363612d7061726b696e676f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736572766963655f62696c6c696e67',_utf8mb4 X'53706f73c3b36220726f7a6c69637a656e6961',_utf8mb4 X'7b226964223a22736572766963655f62696c6c696e67222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'736572766963652d62696c6c696e67');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736572766963655f62696c6c696e67',545 FROM categories WHERE reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736572766963655f62696c6c5f72656365697074',_utf8mb4 X'46616b74757261206c75622072616368756e656b',_utf8mb4 X'7b226964223a22736572766963655f62696c6c5f72656365697074222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736572766963655f62696c6c5f72656365697074',546 FROM categories WHERE reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736572766963655f7765656b656e64',_utf8mb4 X'446f7374c499706e6fc59bc4872077207765656b656e64',_utf8mb4 X'7b226964223a22736572766963655f7765656b656e64222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736572766963655f7765656b656e64',547 FROM categories WHERE reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736572766963655f61636365737369626c65',_utf8mb4 X'4f6273c582756761207a64616c6e61',_utf8mb4 X'7b226964223a22736572766963655f61636365737369626c65222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736572766963655f61636365737369626c65',548 FROM categories WHERE reference_key=_utf8mb4 X'75736c756769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656c656374726963616c5f6d6561737572656d656e7473',_utf8mb4 X'506f6d6961727920656c656b747279637a6e65',_utf8mb4 X'7b226964223a22656c656374726963616c5f6d6561737572656d656e7473222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656c656374726963616c5f6d6561737572656d656e7473',549 FROM categories WHERE reference_key=_utf8mb4 X'656c656b7472796379';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656c656374726963616c5f656d657267656e6379',_utf8mb4 X'496e74657277656e636a652061776172796a6e65',_utf8mb4 X'7b226964223a22656c656374726963616c5f656d657267656e6379222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656c656374726963616c5f656d657267656e6379',550 FROM categories WHERE reference_key=_utf8mb4 X'656c656b7472796379';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706c756d62696e675f656d657267656e6379',_utf8mb4 X'55737577616e696520617761726969',_utf8mb4 X'7b226964223a22706c756d62696e675f656d657267656e6379222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706c756d62696e675f656d657267656e6379',551 FROM categories WHERE reference_key=_utf8mb4 X'6879647261756c696379';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61635f6361706163697479',_utf8mb4 X'4d6f632075727ac485647a656e6961',_utf8mb4 X'7b226964223a2261635f6361706163697479222c2274797065223a22646563696d616c222c22756e6974223a226b57222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61635f6361706163697479',552 FROM categories WHERE reference_key=_utf8mb4 X'6b6c696d6174797a61636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61635f726576696577',_utf8mb4 X'536572776973206f6b7265736f7779',_utf8mb4 X'7b226964223a2261635f726576696577222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61635f726576696577',553 FROM categories WHERE reference_key=_utf8mb4 X'6b6c696d6174797a61636a61';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f70657274795f68656174696e67',553 FROM categories WHERE reference_key=_utf8mb4 X'696e7374616c61636a652d67727a6577637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'72656e6f766174696f6e5f73636f7065',_utf8mb4 X'5a616b72657320726f62c3b374',_utf8mb4 X'7b226964223a2272656e6f766174696f6e5f73636f7065222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2277616c6c73223a22c59a6369616e79222c22666c6f6f72223a22506f64c5826f6769222c2262617468726f6f6d223a22c581617a69656e6b61222c226b69746368656e223a224b7563686e6961222c2266756c6c223a224b6f6d706c656b736f776f227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'72656e6f766174696f6e5f73636f7065',554 FROM categories WHERE reference_key=_utf8mb4 X'75736c7567692d72656d6f6e746f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d6174657269616c735f696e636c75646564',_utf8mb4 X'4d617465726961c5827920772063656e6965',_utf8mb4 X'7b226964223a226d6174657269616c735f696e636c75646564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d6174657269616c735f696e636c75646564',555 FROM categories WHERE reference_key=_utf8mb4 X'75736c7567692d72656d6f6e746f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636c65616e696e675f73636f7065',_utf8mb4 X'526f647a616a207370727ac48574616e6961',_utf8mb4 X'7b226964223a22636c65616e696e675f73636f7065222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22726567756c6172223a22526567756c61726e65222c2264656570223a224772756e746f776e65222c226166746572223a22506f2072656d6f6e636965222c226d6f7665223a22506f20777970726f7761647a6365227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636c65616e696e675f73636f7065',556 FROM categories WHERE reference_key=_utf8mb4 X'7370727a6174616e69652d6d6965737a6b616e';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7061796c6f61645f6b67',556 FROM categories WHERE reference_key=_utf8mb4 X'7472616e73706f72742d692d77796e616a656d';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'63617272795f7570737461697273',_utf8mb4 X'576e6f737a656e696520706f207363686f64616368',_utf8mb4 X'7b226964223a2263617272795f7570737461697273222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'63617272795f7570737461697273',557 FROM categories WHERE reference_key=_utf8mb4 X'70727a6570726f7761647a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7061636b696e67',_utf8mb4 X'50616b6f77616e696520727a65637a79',_utf8mb4 X'7b226964223a227061636b696e67222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7061636b696e67',558 FROM categories WHERE reference_key=_utf8mb4 X'70727a6570726f7761647a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70686f746f5f64656c6976657279',_utf8mb4 X'5465726d696e206f6464616e6961207a646ac499c487',_utf8mb4 X'7b226964223a2270686f746f5f64656c6976657279222c2274797065223a22696e7465676572222c22756e6974223a22646e69222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3336357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70686f746f5f64656c6976657279',559 FROM categories WHERE reference_key=_utf8mb4 X'666f746f677261666961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6775657374735f636f756e74',_utf8mb4 X'4c69637a626120676fc59b6369206f64',_utf8mb4 X'7b226964223a226775657374735f636f756e74222c2274797065223a22696e7465676572222c22756e6974223a226f73c3b362222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a353030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6775657374735f636f756e74',560 FROM categories WHERE reference_key=_utf8mb4 X'6361746572696e67';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'766567616e',_utf8mb4 X'4d656e7520726fc59b6c696e6e65',_utf8mb4 X'7b226964223a22766567616e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'766567616e',561 FROM categories WHERE reference_key=_utf8mb4 X'6361746572696e67';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f696e647573747279',_utf8mb4 X'4272616ec5bc61',_utf8mb4 X'7b226964223a22776f726b5f696e647573747279222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'776f726b2d696e6475737472696573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f696e647573747279',562 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f7374617274',_utf8mb4 X'5465726d696e20726f7a706f637ac499636961',_utf8mb4 X'7b226964223a22776f726b5f7374617274222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f7374617274',563 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f6c616e6775616765',_utf8mb4 X'4ac4997a796b207072616379',_utf8mb4 X'7b226964223a22776f726b5f6c616e6775616765222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a36307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f6c616e6775616765',564 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f736869667473',_utf8mb4 X'5072616361207a6d69616e6f7761',_utf8mb4 X'7b226964223a22776f726b5f736869667473222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f736869667473',565 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f747261696e696e67',_utf8mb4 X'537a6b6f6c656e6965207764726fc5bc656e696f7765',_utf8mb4 X'7b226964223a22776f726b5f747261696e696e67222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f747261696e696e67',566 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f74726176656c',_utf8mb4 X'44656c656761636a65',_utf8mb4 X'7b226964223a22776f726b5f74726176656c222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f74726176656c',567 FROM categories WHERE reference_key=_utf8mb4 X'7072616361';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776f726b5f6475726174696f6e',_utf8mb4 X'437a6173207a61747275646e69656e6961',_utf8mb4 X'7b226964223a22776f726b5f6475726174696f6e222c2274797065223a22696e7465676572222c22756e6974223a226d6965732e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3132307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776f726b5f6475726174696f6e',568 FROM categories WHERE reference_key=_utf8mb4 X'656c61737479637a6e652d7a61747275646e69656e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696e7465726e736869705f70616964',_utf8mb4 X'50c58261746e7920737461c5bc',_utf8mb4 X'7b226964223a22696e7465726e736869705f70616964222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696e7465726e736869705f70616964',569 FROM categories WHERE reference_key=_utf8mb4 X'7374617a652d692d7072616b74796b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'65717569706d656e745f70726f7669646564',_utf8mb4 X'5370727ac49974207a617065776e696f6e79',_utf8mb4 X'7b226964223a2265717569706d656e745f70726f7669646564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'65717569706d656e745f70726f7669646564',570 FROM categories WHERE reference_key=_utf8mb4 X'70726163612d7a64616c6e61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656c656374726f6e6963735f6d616b65',_utf8mb4 X'50726f647563656e74',_utf8mb4 X'7b226964223a226d616e756661637475726572222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'656c656374726f6e6963732d6272616e6473');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656c656374726f6e6963735f6d616b65',571 FROM categories WHERE reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6465766963655f706f776572',_utf8mb4 X'4d6f63207a6e616d696f6e6f7761',_utf8mb4 X'7b226964223a226465766963655f706f776572222c2274797065223a22696e7465676572222c22756e6974223a2257222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a31353030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6465766963655f706f776572',572 FROM categories WHERE reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f726967696e616c5f7061636b6167696e67',_utf8mb4 X'4f727967696e616c6e65206f70616b6f77616e6965',_utf8mb4 X'7b226964223a226f726967696e616c5f7061636b6167696e67222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f726967696e616c5f7061636b6167696e67',573 FROM categories WHERE reference_key=_utf8mb4 X'656c656b74726f6e696b61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73746f726167655f6762',_utf8mb4 X'50616d69c499c487206d61736f7761',_utf8mb4 X'7b226964223a2273746f726167655f6762222c2274797065223a22696e7465676572222c22756e6974223a224742222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3130303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73746f726167655f6762',574 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'72616d5f6762',_utf8mb4 X'50616d69c499c4872052414d',_utf8mb4 X'7b226964223a2272616d5f6762222c2274797065223a22696e7465676572222c22756e6974223a224742222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a343039367d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'72616d5f6762',575 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73637265656e5f696e6368',_utf8mb4 X'50727a656bc485746e6120656b72616e75',_utf8mb4 X'7b226964223a2273637265656e5f696e6368222c2274797065223a22646563696d616c222c22756e6974223a2263616c222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a322c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73637265656e5f696e6368',576 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e69612d692d6b6f6d707574657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626174746572795f6865616c7468',_utf8mb4 X'4b6f6e6479636a6120616b756d756c61746f7261',_utf8mb4 X'7b226964223a22626174746572795f6865616c7468222c2274797065223a22696e7465676572222c22756e6974223a2225222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626174746572795f6865616c7468',577 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6475616c5f73696d',_utf8mb4 X'4475616c2053494d',_utf8mb4 X'7b226964223a226475616c5f73696d222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6475616c5f73696d',578 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6e6574776f726b5f3567',_utf8mb4 X'4f6273c582756761203547',_utf8mb4 X'7b226964223a226e6574776f726b5f3567222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6e6574776f726b5f3567',579 FROM categories WHERE reference_key=_utf8mb4 X'74656c65666f6e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f636573736f72',_utf8mb4 X'50726f6365736f72',_utf8mb4 X'7b226964223a2270726f636573736f72222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a38307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f636573736f72',580 FROM categories WHERE reference_key=_utf8mb4 X'6c6170746f7079';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'677075',_utf8mb4 X'4b61727461206772616669637a6e61',_utf8mb4 X'7b226964223a22677075222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a38307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'677075',581 FROM categories WHERE reference_key=_utf8mb4 X'6c6170746f7079';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'726566726573685f687a',_utf8mb4 X'437ac49973746f746c69776fc59bc487206f64c59b776965c5bc616e6961',_utf8mb4 X'7b226964223a22726566726573685f687a222c2274797065223a22696e7465676572222c22756e6974223a22487a222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a32302c226d6178223a313030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'726566726573685f687a',582 FROM categories WHERE reference_key=_utf8mb4 X'6d6f6e69746f7279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7265736f6c7574696f6e',_utf8mb4 X'526f7a647a69656c637a6fc59bc487',_utf8mb4 X'7b226964223a227265736f6c7574696f6e222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226864223a224844222c22666864223a2246756c6c204844222c22716864223a22514844222c22756864223a22344b20554844227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7265736f6c7574696f6e',583 FROM categories WHERE reference_key=_utf8mb4 X'6d6f6e69746f7279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73656e736f72',_utf8mb4 X'466f726d6174206d617472796379',_utf8mb4 X'7b226964223a2273656e736f72222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22617073223a224150532d43222c226666223a225065c5826e61206b6c61746b61222c226d6674223a224d696b726f20342f33222c226d656469756d223a22c59a7265646e6920666f726d6174227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73656e736f72',584 FROM categories WHERE reference_key=_utf8mb4 X'617061726174792d666f746f6772616669637a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d656761706978656c73',_utf8mb4 X'526f7a647a69656c637a6fc59bc487206d617472796379',_utf8mb4 X'7b226964223a226d656761706978656c73222c2274797065223a22646563696d616c222c22756e6974223a224d50222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3230307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d656761706978656c73',585 FROM categories WHERE reference_key=_utf8mb4 X'617061726174792d666f746f6772616669637a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'656e657267795f636c617373',_utf8mb4 X'4b6c61736120656e657267657479637a6e61',_utf8mb4 X'7b226964223a22656e657267795f636c617373222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2261223a2241222c2262223a2242222c2263223a2243222c2264223a2244222c2265223a2245222c2266223a2246222c2267223a2247227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'656e657267795f636c617373',586 FROM categories WHERE reference_key=_utf8mb4 X'616764';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6170706c69616e63655f7769647468',_utf8mb4 X'537a65726f6b6fc59bc4872075727ac485647a656e6961',_utf8mb4 X'7b226964223a226170706c69616e63655f7769647468222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a352c226d6178223a3430307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6170706c69616e63655f7769647468',587 FROM categories WHERE reference_key=_utf8mb4 X'616764';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d61696e5f6d6174657269616c',_utf8mb4 X'4d617465726961c582',_utf8mb4 X'7b226964223a226d61696e5f6d6174657269616c222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'6d6174657269616c73');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61696e5f6d6174657269616c',588 FROM categories WHERE reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'64656c69766572795f6d6574686f64',_utf8mb4 X'4f646269c3b372206c756220646f7374617761',_utf8mb4 X'7b226964223a2264656c69766572795f6d6574686f64222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'64656c6976657279');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'64656c69766572795f6d6574686f64',589 FROM categories WHERE reference_key=_utf8mb4 X'6275646f776e696374776f2d692d72656d6f6e7479';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7061636b6167655f6d617373',_utf8mb4 X'4d617361206f70616b6f77616e6961',_utf8mb4 X'7b226964223a227061636b6167655f6d617373222c2274797065223a22646563696d616c222c22756e6974223a226b67222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a323030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7061636b6167655f6d617373',590 FROM categories WHERE reference_key=_utf8mb4 X'6d6174657269616c792d6275646f776c616e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746f6f6c5f766f6c74616765',_utf8mb4 X'4e617069c499636965',_utf8mb4 X'7b226964223a22746f6f6c5f766f6c74616765222c2274797065223a22696e7465676572222c22756e6974223a2256222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3430307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746f6f6c5f766f6c74616765',591 FROM categories WHERE reference_key=_utf8mb4 X'656c656b74726f6e61727a65647a6961';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6465766963655f706f776572',591 FROM categories WHERE reference_key=_utf8mb4 X'656c656b74726f6e61727a65647a6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'686561745f7472616e73666572',_utf8mb4 X'50727a656e696b616c6e6fc59bc48720636965706c6e61205577',_utf8mb4 X'7b226964223a22686561745f7472616e73666572222c2274797065223a22646563696d616c222c22756e6974223a22572f286dc2b2c2b74b29222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a397d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'686561745f7472616e73666572',592 FROM categories WHERE reference_key=_utf8mb4 X'73746f6c61726b612d6f6b69656e6e61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'676c6173735f6c6179657273',_utf8mb4 X'4c69637a626120737a7962',_utf8mb4 X'7b226964223a22676c6173735f6c6179657273222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'676c6173735f6c6179657273',593 FROM categories WHERE reference_key=_utf8mb4 X'73746f6c61726b612d6f6b69656e6e61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'666c6f6f725f61726561',_utf8mb4 X'496c6fc59bc4872077207061637a6365',_utf8mb4 X'7b226964223a22666c6f6f725f61726561222c2274797065223a22646563696d616c222c22756e6974223a226dc2b2222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'666c6f6f725f61726561',594 FROM categories WHERE reference_key=_utf8mb4 X'706f646c6f6769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66656e63655f686569676874',_utf8mb4 X'5779736f6b6fc59bc4872070727ac49973c58261',_utf8mb4 X'7b226964223a2266656e63655f686569676874222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31302c226d6178223a3530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66656e63655f686569676874',595 FROM categories WHERE reference_key=_utf8mb4 X'6f67726f647a656e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66656e63655f7370616e',_utf8mb4 X'537a65726f6b6fc59bc4872070727ac49973c58261',_utf8mb4 X'7b226964223a2266656e63655f7370616e222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31302c226d6178223a313230307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66656e63655f7370616e',596 FROM categories WHERE reference_key=_utf8mb4 X'6f67726f647a656e6961';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61696e5f6d6174657269616c',596 FROM categories WHERE reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'64656c69766572795f6d6574686f64',596 FROM categories WHERE reference_key=_utf8mb4 X'646f6d2d692d6f67726f64';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'77696474685f636d',_utf8mb4 X'537a65726f6b6fc59bc487',_utf8mb4 X'7b226964223a2277696474685f636d222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a313030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'77696474685f636d',597 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6865696768745f636d',_utf8mb4 X'5779736f6b6fc59bc487',_utf8mb4 X'7b226964223a226865696768745f636d222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a313030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6865696768745f636d',598 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'64657074685f636d',_utf8mb4 X'47c582c499626f6b6fc59bc487',_utf8mb4 X'7b226964223a2264657074685f636d222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a313030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'64657074685f636d',599 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'617373656d626c6564',_utf8mb4 X'4d6f6e7461c5bc20772063656e6965',_utf8mb4 X'7b226964223a22617373656d626c6564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'617373656d626c6564',600 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d646f6d75';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c696768745f6c756d656e73',_utf8mb4 X'537472756d6965c58420c59b77696174c58261',_utf8mb4 X'7b226964223a226c696768745f6c756d656e73222c2274797065223a22696e7465676572222c22756e6974223a226c6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a35303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c696768745f6c756d656e73',601 FROM categories WHERE reference_key=_utf8mb4 X'6f73776965746c656e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6c6f725f6b656c76696e',_utf8mb4 X'54656d706572617475726120626172776f7761',_utf8mb4 X'7b226964223a22636f6c6f725f6b656c76696e222c2274797065223a22696e7465676572222c22756e6974223a224b222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a313530302c226d6178223a31303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6c6f725f6b656c76696e',602 FROM categories WHERE reference_key=_utf8mb4 X'6f73776965746c656e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706c616e745f686569676874',_utf8mb4 X'5779736f6b6fc59bc487207361647a6f6e6b69',_utf8mb4 X'7b226964223a22706c616e745f686569676874222c2274797065223a22696e7465676572222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a353030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706c616e745f686569676874',603 FROM categories WHERE reference_key=_utf8mb4 X'726f736c696e792d6f67726f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66726f73745f726573697374616e74',_utf8mb4 X'4d726f7a6f6f64706f726e6fc59bc487',_utf8mb4 X'7b226964223a2266726f73745f726573697374616e74222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66726f73745f726573697374616e74',604 FROM categories WHERE reference_key=_utf8mb4 X'726f736c696e792d6f67726f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706f6f6c5f6361706163697479',_utf8mb4 X'506f6a656d6e6fc59bc48720626173656e75',_utf8mb4 X'7b226964223a22706f6f6c5f6361706163697479222c2274797065223a22696e7465676572222c22756e6974223a226c222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a313030303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706f6f6c5f6361706163697479',605 FROM categories WHERE reference_key=_utf8mb4 X'626173656e79';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61696e5f6d6174657269616c',605 FROM categories WHERE reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636c6f7468696e675f73697a65',_utf8mb4 X'526f7a6d696172',_utf8mb4 X'7b226964223a22636c6f7468696e675f73697a65222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a747275652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'636c6f7468696e672d73697a6573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636c6f7468696e675f73697a65',606 FROM categories WHERE reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6761726d656e745f636f6c6f72',_utf8mb4 X'4b6f6c6f72',_utf8mb4 X'7b226964223a226761726d656e745f636f6c6f72222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a36307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6761726d656e745f636f6c6f72',607 FROM categories WHERE reference_key=_utf8mb4 X'6d6f6461';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73686f655f73697a65',_utf8mb4 X'526f7a6d696172206f6275776961204555',_utf8mb4 X'7b226964223a2273686f655f73697a65222c2274797065223a22646563696d616c222c22756e6974223a224555222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31352c226d6178223a35357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73686f655f73697a65',608 FROM categories WHERE reference_key=_utf8mb4 X'6f62757769652d692d646f6461746b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61756469656e636573',_utf8mb4 X'4f6462696f726379',_utf8mb4 X'7b226964223a2261756469656e636573222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',_utf8mb4 X'61756469656e636573');

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61756469656e636573',609 FROM categories WHERE reference_key=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d696e5f616765',_utf8mb4 X'5769656b206f64',_utf8mb4 X'7b226964223a226d696e5f616765222c2274797065223a22696e7465676572222c22756e6974223a226d6965732e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3231367d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d696e5f616765',610 FROM categories WHERE reference_key=_utf8mb4 X'646c612d647a69656369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6368696c645f686569676874',_utf8mb4 X'577a726f737420647a6965636b61',_utf8mb4 X'7b226964223a226368696c645f686569676874222c2274797065223a2272616e6765222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a34302c226d6178223a3135307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6368696c645f686569676874',611 FROM categories WHERE reference_key=_utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'62696379636c655f6672616d65',_utf8mb4 X'526f7a6d6961722072616d79',_utf8mb4 X'7b226964223a2262696379636c655f6672616d65222c2274797065223a22646563696d616c222c22756e6974223a22636d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31352c226d6178223a38357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'62696379636c655f6672616d65',612 FROM categories WHERE reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776865656c5f696e63686573',_utf8mb4 X'c59a7265646e696361206bc3b3c582',_utf8mb4 X'7b226964223a22776865656c5f696e63686573222c2274797065223a22646563696d616c222c22756e6974223a2263616c222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31302c226d6178223a34307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776865656c5f696e63686573',613 FROM categories WHERE reference_key=_utf8mb4 X'726f77657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626174746572795f7768',_utf8mb4 X'506f6a656d6e6fc59bc48720616b756d756c61746f7261',_utf8mb4 X'7b226964223a22626174746572795f7768222c2274797065223a22696e7465676572222c22756e6974223a225768222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a32302c226d6178223a343030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626174746572795f7768',614 FROM categories WHERE reference_key=_utf8mb4 X'726f776572792d656c656b747279637a6e65';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'64656c69766572795f6d6574686f64',614 FROM categories WHERE reference_key=_utf8mb4 X'7779706f73617a656e69652d70727a656473696562696f72737477';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73746572696c697a6564',_utf8mb4 X'506f2073746572796c697a61636a69',_utf8mb4 X'7b226964223a2273746572696c697a6564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73746572696c697a6564',615 FROM categories WHERE reference_key=_utf8mb4 X'6b6f74792d646f2d61646f70636a69';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736572766963655f62696c6c696e67',615 FROM categories WHERE reference_key=_utf8mb4 X'6f7069656b612d6e61642d7a776965727a6574616d69';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61756469656e636573',615 FROM categories WHERE reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6475726174696f6e5f6d696e75746573',_utf8mb4 X'437a6173207a616ac499c487',_utf8mb4 X'7b226964223a226475726174696f6e5f6d696e75746573222c2274797065223a22696e7465676572222c22756e6974223a226d696e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a352c226d6178223a313434307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6475726174696f6e5f6d696e75746573',616 FROM categories WHERE reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6365727469666963617465',_utf8mb4 X'436572747966696b61742075637a6573746e6963747761',_utf8mb4 X'7b226964223a226365727469666963617465222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6365727469666963617465',617 FROM categories WHERE reference_key=_utf8mb4 X'6564756b61636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6573736f6e5f6f6e6c696e65',_utf8mb4 X'4c656b636a61206f6e6c696e65',_utf8mb4 X'7b226964223a226c6573736f6e5f6f6e6c696e65222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6573736f6e5f6f6e6c696e65',618 FROM categories WHERE reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c616e67756167655f6c6576656c',_utf8mb4 X'506f7a696f6d206ac4997a796b61',_utf8mb4 X'7b226964223a226c616e67756167655f6c6576656c222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226131223a224131222c226132223a224132222c226231223a224231222c226232223a224232222c226331223a224331222c226332223a224332227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c616e67756167655f6c6576656c',619 FROM categories WHERE reference_key=_utf8mb4 X'6a657a796b69';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6475726174696f6e5f6d696e75746573',619 FROM categories WHERE reference_key=_utf8mb4 X'75726f6461';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'686f6d655f7669736974',_utf8mb4 X'57697a79746120646f6d6f7761',_utf8mb4 X'7b226964223a22686f6d655f7669736974222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'686f6d655f7669736974',620 FROM categories WHERE reference_key=_utf8mb4 X'7265686162696c697461636a612d692d7370727a6574';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f7065726174696e675f686f757273',_utf8mb4 X'50727a65707261636f77616e65206d6f746f676f647a696e79',_utf8mb4 X'7b226964223a226f7065726174696e675f686f757273222c2274797065223a22696e7465676572222c22756e6974223a2268222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3230303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f7065726174696e675f686f757273',621 FROM categories WHERE reference_key=_utf8mb4 X'6d61737a796e792d692d6c6f67697374796b61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'666f726b5f686569676874',_utf8mb4 X'5779736f6b6fc59bc48720706f646e6f737a656e6961',_utf8mb4 X'7b226964223a22666f726b5f686569676874222c2274797065223a22646563696d616c222c22756e6974223a226d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a35307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'666f726b5f686569676874',622 FROM categories WHERE reference_key=_utf8mb4 X'776f7a6b692d7769646c6f7765';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f7065726174696e675f686f757273',622 FROM categories WHERE reference_key=_utf8mb4 X'6d61737a796e792d726f6c6e69637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'62617463685f6b67',_utf8mb4 X'5769656c6b6fc59bc48720706172746969',_utf8mb4 X'7b226964223a2262617463685f6b67222c2274797065223a22646563696d616c222c22756e6974223a226b67222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a313030303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'62617463685f6b67',623 FROM categories WHERE reference_key=_utf8mb4 X'70726f64756b636a612d726f6c6e69637a61';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626572746873',623 FROM categories WHERE reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f7665726e696768745f636865636b696e',_utf8mb4 X'53616d6f647a69656c6e7920636865636b2d696e',_utf8mb4 X'7b226964223a226f7665726e696768745f636865636b696e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f7665726e696768745f636865636b696e',624 FROM categories WHERE reference_key=_utf8mb4 X'6e6f636c656769';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61756469656e636573',624 FROM categories WHERE reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6475726174696f6e5f6d696e75746573',624 FROM categories WHERE reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61636365737369626c655f656e747279',624 FROM categories WHERE reference_key=_utf8mb4 X'77796461727a656e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626f6f6b5f6c616e6775616765',_utf8mb4 X'4ac4997a796b20777964616e6961',_utf8mb4 X'7b226964223a22626f6f6b5f6c616e6775616765222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a36307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626f6f6b5f6c616e6775616765',625 FROM categories WHERE reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6973626e',_utf8mb4 X'4953424e',_utf8mb4 X'7b226964223a226973626e222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a32347d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6973626e',626 FROM categories WHERE reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7075626c69636174696f6e5f79656172',_utf8mb4 X'526f6b20777964616e6961',_utf8mb4 X'7b226964223a227075626c69636174696f6e5f79656172222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a313435302c226d6178223a323130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7075626c69636174696f6e5f79656172',627 FROM categories WHERE reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'626f6f6b5f7061676573',_utf8mb4 X'4c69637a6261207374726f6e',_utf8mb4 X'7b226964223a22626f6f6b5f7061676573222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a333030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'626f6f6b5f7061676573',628 FROM categories WHERE reference_key=_utf8mb4 X'6b7369617a6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'65646974696f6e5f666f726d6174',_utf8mb4 X'466f726d617420777964616e6961',_utf8mb4 X'7b226964223a2265646974696f6e5f666f726d6174222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2276696e796c223a2257696e796c222c226364223a224344222c22647664223a22445644222c22626c75223a22426c752d726179222c2274617065223a225461c59b6d61227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'65646974696f6e5f666f726d6174',629 FROM categories WHERE reference_key=_utf8mb4 X'6e6f736e696b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6c6c656374696f6e5f6f726967696e',_utf8mb4 X'506f63686f647a656e6965',_utf8mb4 X'7b226964223a22636f6c6c656374696f6e5f6f726967696e222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6c6c656374696f6e5f6f726967696e',630 FROM categories WHERE reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f64756374696f6e5f79656172',_utf8mb4 X'526f6b2077796b6f6e616e6961',_utf8mb4 X'7b226964223a2270726f64756374696f6e5f79656172222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a313030302c226d6178223a323130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f64756374696f6e5f79656172',631 FROM categories WHERE reference_key=_utf8mb4 X'70727a65646d696f74792d6b6f6c656b636a6f6e6572736b6965';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61696e5f6d6174657269616c',631 FROM categories WHERE reference_key=_utf8mb4 X'616e74796b692d692d777a6f726e696374776f';

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61696e5f6d6174657269616c',631 FROM categories WHERE reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'706572736f6e616c697a6174696f6e',_utf8mb4 X'506572736f6e616c697a61636a61',_utf8mb4 X'7b226964223a22706572736f6e616c697a6174696f6e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'706572736f6e616c697a6174696f6e',632 FROM categories WHERE reference_key=_utf8mb4 X'7779726f62792d72656b6f647a69656c6e69637a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696e737472756d656e745f6b657973',_utf8mb4 X'4c69637a6261206b6c617769737a79',_utf8mb4 X'7b226964223a22696e737472756d656e745f6b657973222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31322c226d6178223a3130387d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696e737472756d656e745f6b657973',633 FROM categories WHERE reference_key=_utf8mb4 X'696e737472756d656e74792d6b6c617769737a6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'65786368616e67655f666f72',_utf8mb4 X'4f637a656b6977616e612077796d69616e61',_utf8mb4 X'7b226964223a2265786368616e67655f666f72222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a747275652c2272756c6573223a7b226d6178223a3134307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'65786368616e67655f666f72',634 FROM categories WHERE reference_key=_utf8mb4 X'77796d69616e612d727a65637a79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696e636964656e745f64617465',_utf8mb4 X'44617461207a6461727a656e6961',_utf8mb4 X'7b226964223a22696e636964656e745f64617465222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696e636964656e745f64617465',635 FROM categories WHERE reference_key=_utf8mb4 X'7a677562792d692d7a6e616c657a696f6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d6f746f726379636c655f616273',_utf8mb4 X'414253',_utf8mb4 X'7b226964223a226d6f746f726379636c655f616273222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d6f746f726379636c655f616273',636 FROM categories WHERE reference_key=_utf8mb4 X'6d6f746f63796b6c65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736561745f686569676874',_utf8mb4 X'5779736f6b6fc59bc48720736965647a656e6961',_utf8mb4 X'7b226964223a22736561745f686569676874222c2274797065223a22696e7465676572222c22756e6974223a226d6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a3330302c226d6178223a313530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736561745f686569676874',637 FROM categories WHERE reference_key=_utf8mb4 X'6d6f746f63796b6c65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d61785f64657369676e5f7370656564',_utf8mb4 X'5072c499646b6fc59bc487206b6f6e737472756b63796a6e61',_utf8mb4 X'7b226964223a226d61785f64657369676e5f7370656564222c2274797065223a22696e7465676572222c22756e6974223a226b6d2f68222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3330307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61785f64657369676e5f7370656564',638 FROM categories WHERE reference_key=_utf8mb4 X'6d6f746f726f77657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7374616e64696e675f706c61636573',_utf8mb4 X'4d69656a7363612073746f6ac4856365',_utf8mb4 X'7b226964223a227374616e64696e675f706c61636573222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3136307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7374616e64696e675f706c61636573',639 FROM categories WHERE reference_key=_utf8mb4 X'6175746f627573792d692d62757379';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61786c65735f636f756e74',_utf8mb4 X'4c69637a6261206f7369',_utf8mb4 X'7b226964223a2261786c65735f636f756e74222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a31307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61786c65735f636f756e74',640 FROM categories WHERE reference_key=_utf8mb4 X'70727a79637a657079';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'747261696c65725f6272616b65',_utf8mb4 X'48616d756c6563206e616a617a646f7779',_utf8mb4 X'7b226964223a22747261696c65725f6272616b65222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'747261696c65725f6272616b65',641 FROM categories WHERE reference_key=_utf8mb4 X'70727a79637a657079';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66726573685f77617465725f6361706163697479',_utf8mb4 X'5a62696f726e696b20776f647920637a797374656a',_utf8mb4 X'7b226964223a2266726573685f77617465725f6361706163697479222c2274797065223a22696e7465676572222c22756e6974223a226c222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a323030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66726573685f77617465725f6361706163697479',642 FROM categories WHERE reference_key=_utf8mb4 X'6b616d70657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f6e626f6172645f73686f776572',_utf8mb4 X'507279737a6e6963',_utf8mb4 X'7b226964223a226f6e626f6172645f73686f776572222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f6e626f6172645f73686f776572',643 FROM categories WHERE reference_key=_utf8mb4 X'6b616d70657279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6d70617469626c655f6d6f64656c73',_utf8mb4 X'4b6f6d7061747962696c6e652073616d6f63686f6479',_utf8mb4 X'7b226964223a22636f6d70617469626c655f6d6f64656c73222c2274797065223a2274657874222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d6178223a3132307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6d70617469626c655f6d6f64656c73',644 FROM categories WHERE reference_key=_utf8mb4 X'637a657363692d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'726f6f665f6c6f6164',_utf8mb4 X'4d616b73796d616c6e79207564c5ba776967',_utf8mb4 X'7b226964223a22726f6f665f6c6f6164222c2274797065223a22696e7465676572222c22756e6974223a226b67222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3330307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'726f6f665f6c6f6164',645 FROM categories WHERE reference_key=_utf8mb4 X'626167617a6e696b692d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'746972655f73746f72616765',_utf8mb4 X'50727a6563686f77616e6965206f706f6e',_utf8mb4 X'7b226964223a22746972655f73746f72616765222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'746972655f73746f72616765',646 FROM categories WHERE reference_key=_utf8mb4 X'77756c6b616e697a61636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7061696e745f70726f74656374696f6e',_utf8mb4 X'5a6162657a706965637a656e6965206c616b69657275',_utf8mb4 X'7b226964223a227061696e745f70726f74656374696f6e222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22776178223a22576f736b222c22636572616d6963223a22436572616d696b61222c22707066223a22466f6c696120505046227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7061696e745f70726f74656374696f6e',647 FROM categories WHERE reference_key=_utf8mb4 X'64657461696c696e672d73616d6f63686f646f7779';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73657061726174655f6b69746368656e',_utf8mb4 X'4f64647a69656c6e61206b7563686e6961',_utf8mb4 X'7b226964223a2273657061726174655f6b69746368656e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73657061726174655f6b69746368656e',648 FROM categories WHERE reference_key=_utf8mb4 X'6b6177616c65726b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'726f6f6d5f616363657373',_utf8mb4 X'446f7374c4997020646f20637ac499c59b636920777370c3b36c6e796368',_utf8mb4 X'7b226964223a22726f6f6d5f616363657373222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226b69746368656e223a224b7563686e6961222c2262617468726f6f6d223a22c581617a69656e6b61222c2262616c636f6e79223a2242616c6b6f6e227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'726f6f6d5f616363657373',649 FROM categories WHERE reference_key=_utf8mb4 X'706f6b6f6a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6578697374696e675f6c65617365',_utf8mb4 X'416b7475616c6e6120756d6f7761206e616a6d75',_utf8mb4 X'7b226964223a226578697374696e675f6c65617365222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6578697374696e675f6c65617365',650 FROM categories WHERE reference_key=_utf8mb4 X'6170617274616d656e74792d696e776573747963796a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'796561725f726f756e645f757365',_utf8mb4 X'55c5bc79746b6f77616e6965206361c5826f726f637a6e65',_utf8mb4 X'7b226964223a22796561725f726f756e645f757365222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'796561725f726f756e645f757365',651 FROM categories WHERE reference_key=_utf8mb4 X'646f6d792d6c65746e69736b6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6f63616c5f706c616e',_utf8mb4 X'4f626ac4997461206d69656a73636f77796d20706c616e656d',_utf8mb4 X'7b226964223a226c6f63616c5f706c616e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6f63616c5f706c616e',652 FROM categories WHERE reference_key=_utf8mb4 X'647a69616c6b692d6275646f776c616e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c616e645f636c617373',_utf8mb4 X'4b6c617361206772756e7475',_utf8mb4 X'7b226964223a226c616e645f636c617373222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2269223a2249222c226969223a224949222c2269696961223a2249494961222c2269696962223a2249494962222c22697661223a22495661222c22697662223a22495662222c2276223a2256222c227669223a225649227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c616e645f636c617373',653 FROM categories WHERE reference_key=_utf8mb4 X'647a69616c6b692d726f6c6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f66666963655f776f726b73746174696f6e73',_utf8mb4 X'4c69637a6261207374616e6f7769736b207072616379',_utf8mb4 X'7b226964223a226f66666963655f776f726b73746174696f6e73222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a323030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f66666963655f776f726b73746174696f6e73',654 FROM categories WHERE reference_key=_utf8mb4 X'6269757261';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d656574696e675f726f6f6d73',_utf8mb4 X'4c69637a62612073616c2073706f746b61c584',_utf8mb4 X'7b226964223a226d656574696e675f726f6f6d73222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3230307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d656574696e675f726f6f6d73',655 FROM categories WHERE reference_key=_utf8mb4 X'6269757261';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73686f7066726f6e74',_utf8mb4 X'57697472796e61206f6420756c696379',_utf8mb4 X'7b226964223a2273686f7066726f6e74222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73686f7066726f6e74',656 FROM categories WHERE reference_key=_utf8mb4 X'6c6f6b616c652d75736c75676f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696e647573747269616c5f706f776572',_utf8mb4 X'50727a79c582c485637a65206d6f6379',_utf8mb4 X'7b226964223a22696e647573747269616c5f706f776572222c2274797065223a22696e7465676572222c22756e6974223a226b57222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a31303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696e647573747269616c5f706f776572',657 FROM categories WHERE reference_key=_utf8mb4 X'68616c652d70726f64756b63796a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6f6164696e675f646f636b73',_utf8mb4 X'4c69637a626120646f6bc3b377',_utf8mb4 X'7b226964223a226c6f6164696e675f646f636b73222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a313030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6f6164696e675f646f636b73',658 FROM categories WHERE reference_key=_utf8mb4 X'6d6167617a796e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'74656d70657261747572655f636f6e74726f6c6c6564',_utf8mb4 X'4b6f6e74726f6c612074656d7065726174757279',_utf8mb4 X'7b226964223a2274656d70657261747572655f636f6e74726f6c6c6564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'74656d70657261747572655f636f6e74726f6c6c6564',659 FROM categories WHERE reference_key=_utf8mb4 X'6d6167617a796e79';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'77696e646f77735f636f756e74',_utf8mb4 X'4c69637a6261206f6b69656e',_utf8mb4 X'7b226964223a2277696e646f77735f636f756e74222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'77696e646f77735f636f756e74',660 FROM categories WHERE reference_key=_utf8mb4 X'6d796369652d6f6b69656e';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6661627269635f7479706573',_utf8mb4 X'4f6273c58275676977616e6520706f776965727a63686e6965',_utf8mb4 X'7b226964223a226661627269635f7479706573222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22636c6f7468223a22546b616e696e61222c226c656174686572223a22536bc3b37261222c2276656c6f7572223a2257656c7572227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6661627269635f7479706573',661 FROM categories WHERE reference_key=_utf8mb4 X'637a79737a637a656e69652d746170696365726b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d696e5f636c656172696e675f61726561',_utf8mb4 X'4d696e696d616c6e6120706f776965727a63686e6961',_utf8mb4 X'7b226964223a226d696e5f636c656172696e675f61726561222c2274797065223a22696e7465676572222c22756e6974223a226dc2b2222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3130303030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d696e5f636c656172696e675f61726561',662 FROM categories WHERE reference_key=_utf8mb4 X'6f64736e69657a616e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70616c6c6574735f636f756e74',_utf8mb4 X'4c69637a62612070616c6574',_utf8mb4 X'7b226964223a2270616c6c6574735f636f756e74222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3230307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70616c6c6574735f636f756e74',663 FROM categories WHERE reference_key=_utf8mb4 X'7472616e73706f72742d70616c6574';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7461696c5f6c696674',_utf8mb4 X'57696e6461207a61c58261646f77637a61',_utf8mb4 X'7b226964223a227461696c5f6c696674222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7461696c5f6c696674',664 FROM categories WHERE reference_key=_utf8mb4 X'7472616e73706f72742d70616c6574';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776562736974655f706c6174666f726d',_utf8mb4 X'506c6174666f726d61',_utf8mb4 X'7b226964223a22776562736974655f706c6174666f726d222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22776f72647072657373223a22576f72645072657373222c2273686f70696679223a2253686f70696679222c22637573746f6d223a2257c58261736e6520726f7a7769c4857a616e6965227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776562736974655f706c6174666f726d',665 FROM categories WHERE reference_key=_utf8mb4 X'70726f6a656b746f77616e69652d7374726f6e2d696e7465726e65746f77796368';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d61726b6574696e675f6368616e6e656c73',_utf8mb4 X'4b616e61c58279206f6273c582756769',_utf8mb4 X'7b226964223a226d61726b6574696e675f6368616e6e656c73222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22736561726368223a225779737a756b697761726b69222c22736f6369616c223a224d656469612073706fc58265637a6e6fc59b63696f7765222c22656d61696c223a22452d6d61696c222c22636f6e74656e74223a22547265c59b6369227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d61726b6574696e675f6368616e6e656c73',666 FROM categories WHERE reference_key=_utf8mb4 X'75736c7567692d6d61726b6574696e676f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6163636f756e74696e675f73636f7065',_utf8mb4 X'526f647a616a2065776964656e636a69',_utf8mb4 X'7b226964223a226163636f756e74696e675f73636f7065222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226b706972223a224b506952222c227279637a616c74223a225279637a61c58274222c2266756c6c223a225065c5826e65206b7369c4996769227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6163636f756e74696e675f73636f7065',667 FROM categories WHERE reference_key=_utf8mb4 X'6b736965676f776f7363';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'66697474696e675f617661696c61626c65',_utf8mb4 X'50727a796d6961726b61',_utf8mb4 X'7b226964223a2266697474696e675f617661696c61626c65222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'66697474696e675f617661696c61626c65',668 FROM categories WHERE reference_key=_utf8mb4 X'75736c7567692d6b7261776965636b6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'766964656f5f6475726174696f6e',_utf8mb4 X'44c58275676fc59bc48720676f746f7765676f2066696c6d75',_utf8mb4 X'7b226964223a22766964656f5f6475726174696f6e222c2274797065223a2272616e6765222c22756e6974223a226d696e222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3336307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'766964656f5f6475726174696f6e',669 FROM categories WHERE reference_key=_utf8mb4 X'66696c6d6f77616e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6f7574646f6f725f6576656e74',_utf8mb4 X'4f6273c58275676120706c656e65726f7761',_utf8mb4 X'7b226964223a226f7574646f6f725f6576656e74222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6f7574646f6f725f6576656e74',670 FROM categories WHERE reference_key=_utf8mb4 X'6f7267616e697a61636a612d696d7072657a';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70726f746563746976655f636c6f7468696e67',_utf8mb4 X'5a617065776e696f6e61206f647a6965c5bc206f6368726f6e6e61',_utf8mb4 X'7b226964223a2270726f746563746976655f636c6f7468696e67222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70726f746563746976655f636c6f7468696e67',671 FROM categories WHERE reference_key=_utf8mb4 X'70726f64756b636a61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'666f726b6c6966745f6c6963656e7365',_utf8mb4 X'57796d6167616e652075707261776e69656e696120554454',_utf8mb4 X'7b226964223a22666f726b6c6966745f6c6963656e7365222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'666f726b6c6966745f6c6963656e7365',672 FROM categories WHERE reference_key=_utf8mb4 X'70726163652d6d6167617a796e6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73616e69746172795f6365727469666963617465',_utf8mb4 X'57796d6167616e65206f727a65637a656e69652073616e697461726e65',_utf8mb4 X'7b226964223a2273616e69746172795f6365727469666963617465222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73616e69746172795f6365727469666963617465',673 FROM categories WHERE reference_key=_utf8mb4 X'67617374726f6e6f6d6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73746166665f6163636f6d6d6f646174696f6e',_utf8mb4 X'5a616b77617465726f77616e696520707261636f776e696b61',_utf8mb4 X'7b226964223a2273746166665f6163636f6d6d6f646174696f6e222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73746166665f6163636f6d6d6f646174696f6e',674 FROM categories WHERE reference_key=_utf8mb4 X'70726163612d73657a6f6e6f7761';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'736561736f6e5f656e64',_utf8mb4 X'5465726d696e207a616b6fc584637a656e69612073657a6f6e75',_utf8mb4 X'7b226964223a22736561736f6e5f656e64222c2274797065223a2264617465222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'736561736f6e5f656e64',675 FROM categories WHERE reference_key=_utf8mb4 X'70726163612d73657a6f6e6f7761';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6573736f6e5f67726f75705f73697a65',_utf8mb4 X'4c69637a65626e6fc59bc487206772757079',_utf8mb4 X'7b226964223a226c6573736f6e5f67726f75705f73697a65222c2274797065223a22696e7465676572222c22756e6974223a226f73c3b362222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6573736f6e5f67726f75705f73697a65',676 FROM categories WHERE reference_key=_utf8mb4 X'6b6f726570657479636a65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f757273655f686f757273',_utf8mb4 X'4c69637a626120676f647a696e206b75727375',_utf8mb4 X'7b226964223a22636f757273655f686f757273222c2274797065223a22696e7465676572222c22756e6974223a2268222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a333030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f757273655f686f757273',677 FROM categories WHERE reference_key=_utf8mb4 X'6b757273792d7a61776f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'696c6c7573747261746564',_utf8mb4 X'577964616e696520696c757374726f77616e65',_utf8mb4 X'7b226964223a22696c6c7573747261746564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'696c6c7573747261746564',678 FROM categories WHERE reference_key=_utf8mb4 X'6b7369617a6b692d646c612d647a69656369';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7374726f6c6c65725f636f6e666967',_utf8mb4 X'4b6f6e666967757261636a612077c3b37a6b61',_utf8mb4 X'7b226964223a227374726f6c6c65725f636f6e666967222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226361727279636f74223a2247c582c499626f6b69222c226275676779223a225370616365726f7779222c2264756f223a223220772031222c227472696f223a223320772031227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7374726f6c6c65725f636f6e666967',679 FROM categories WHERE reference_key=_utf8mb4 X'776f7a6b692d647a69656369656365';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'69736f666978',_utf8mb4 X'4d6f636f77616e69652049534f464958',_utf8mb4 X'7b226964223a2269736f666978222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'69736f666978',680 FROM categories WHERE reference_key=_utf8mb4 X'666f74656c696b692d73616d6f63686f646f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6d617474726573735f696e636c75646564',_utf8mb4 X'4d6174657261632077206b6f6d706c65636965',_utf8mb4 X'7b226964223a226d617474726573735f696e636c75646564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6d617474726573735f696e636c75646564',681 FROM categories WHERE reference_key=_utf8mb4 X'6c6f7a65637a6b61';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6e736f6c655f73746f72616765',_utf8mb4 X'506f6a656d6e6fc59bc487206479736b75',_utf8mb4 X'7b226964223a22636f6e736f6c655f73746f72616765222c2274797065223a22696e7465676572222c22756e6974223a224742222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a31362c226d6178223a383139327d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6e736f6c655f73746f72616765',682 FROM categories WHERE reference_key=_utf8mb4 X'6b6f6e736f6c65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f6e74726f6c6c6572735f696e636c75646564',_utf8mb4 X'4c69637a6261206b6f6e74726f6c6572c3b377',_utf8mb4 X'7b226964223a22636f6e74726f6c6c6572735f696e636c75646564222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a387d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f6e74726f6c6c6572735f696e636c75646564',683 FROM categories WHERE reference_key=_utf8mb4 X'6b6f6e736f6c65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6e6f6973655f63616e63656c',_utf8mb4 X'416b7479776e6120726564756b636a61206861c582617375',_utf8mb4 X'7b226964223a226e6f6973655f63616e63656c222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6e6f6973655f63616e63656c',684 FROM categories WHERE reference_key=_utf8mb4 X'736c75636861776b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6865616470686f6e655f636f6e6e656374696f6e',_utf8mb4 X'c581c485637a6e6fc59bc487',_utf8mb4 X'7b226964223a226865616470686f6e655f636f6e6e656374696f6e222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226a61636b223a224a61636b222c22757362223a22555342222c226274223a22426c7565746f6f7468222c22726164696f223a2242657a70727a65776f646f776120322c342047487a227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6865616470686f6e655f636f6e6e656374696f6e',685 FROM categories WHERE reference_key=_utf8mb4 X'736c75636861776b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7468726f775f726174696f',_utf8mb4 X'577370c3b3c582637a796e6e696b2070726f6a656b636a69',_utf8mb4 X'7b226964223a227468726f775f726174696f222c2274797065223a22646563696d616c222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a31307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7468726f775f726174696f',686 FROM categories WHERE reference_key=_utf8mb4 X'70726f6a656b746f7279';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c656e735f666f63616c5f6c656e677468',_utf8mb4 X'4f676e69736b6f7761',_utf8mb4 X'7b226964223a226c656e735f666f63616c5f6c656e677468222c2274797065223a2272616e6765222c22756e6974223a226d6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a342c226d6178223a323030307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c656e735f666f63616c5f6c656e677468',687 FROM categories WHERE reference_key=_utf8mb4 X'6f6269656b74797779';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c656e735f6170657274757265',_utf8mb4 X'4e616a7769c4996b737a79206f7477c3b3722070727a7973c5826f6e79',_utf8mb4 X'7b226964223a226c656e735f6170657274757265222c2274797065223a22646563696d616c222c22756e6974223a22662f222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a34357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c656e735f6170657274757265',688 FROM categories WHERE reference_key=_utf8mb4 X'6f6269656b74797779';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6475706c65785f7072696e74',_utf8mb4 X'4472756b206477757374726f6e6e79',_utf8mb4 X'7b226964223a226475706c65785f7072696e74222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6475706c65785f7072696e74',689 FROM categories WHERE reference_key=_utf8mb4 X'6472756b61726b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'70617065725f73697a65',_utf8mb4 X'466f726d61742070617069657275',_utf8mb4 X'7b226964223a2270617065725f73697a65222c2274797065223a226d756c7469706c65222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b226133223a224133222c226134223a224134222c226135223a224135222c226c6574746572223a224c6574746572227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'70617065725f73697a65',690 FROM categories WHERE reference_key=_utf8mb4 X'6472756b61726b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'65746865726e65745f706f727473',_utf8mb4 X'4c69637a626120706f7274c3b3772045746865726e6574',_utf8mb4 X'7b226964223a2265746865726e65745f706f727473222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3132387d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'65746865726e65745f706f727473',691 FROM categories WHERE reference_key=_utf8mb4 X'75727a61647a656e69612d73696563696f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'776966695f7374616e64617264',_utf8mb4 X'5374616e64617264205769e280914669',_utf8mb4 X'7b226964223a22776966695f7374616e64617264222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b227769666934223a225769e2809146692034222c227769666935223a225769e2809146692035222c227769666936223a225769e2809146692036222c22776966693665223a225769e280914669203645222c227769666937223a225769e2809146692037227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'776966695f7374616e64617264',692 FROM categories WHERE reference_key=_utf8mb4 X'75727a61647a656e69612d73696563696f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'636f756e746572746f705f696e636c75646564',_utf8mb4 X'426c61742077207a65737461776965',_utf8mb4 X'7b226964223a22636f756e746572746f705f696e636c75646564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'636f756e746572746f705f696e636c75646564',693 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d6b756368656e6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73696e6b5f696e636c75646564',_utf8mb4 X'556d7977616c6b612077207a65737461776965',_utf8mb4 X'7b226964223a2273696e6b5f696e636c75646564222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73696e6b5f696e636c75646564',694 FROM categories WHERE reference_key=_utf8mb4 X'6d65626c652d646f2d6c617a69656e6b69';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'69727269676174696f6e5f7a6f6e6573',_utf8mb4 X'4c69637a62612073656b636a69206e617761646e69616e6961',_utf8mb4 X'7b226964223a2269727269676174696f6e5f7a6f6e6573222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'69727269676174696f6e5f7a6f6e6573',695 FROM categories WHERE reference_key=_utf8mb4 X'6e617761646e69616e6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6772696c6c5f6675656c',_utf8mb4 X'5a6173696c616e6965206772696c6c61',_utf8mb4 X'7b226964223a226772696c6c5f6675656c222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b2263686172636f616c223a2257c4996769656c222c22676173223a2247617a222c22656c656374726963223a225072c48564227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6772696c6c5f6675656c',696 FROM categories WHERE reference_key=_utf8mb4 X'6772696c6c65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73686164655f61726561',_utf8mb4 X'506f776965727a63686e6961206f73c5826f6e79',_utf8mb4 X'7b226964223a2273686164655f61726561222c2274797065223a22646563696d616c222c22756e6974223a226dc2b2222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3130307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73686164655f61726561',697 FROM categories WHERE reference_key=_utf8mb4 X'70617261736f6c652d692d7a616461737a656e6961';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'62696379636c655f6765617273',_utf8mb4 X'4c69637a62612062696567c3b377',_utf8mb4 X'7b226964223a2262696379636c655f6765617273222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a33367d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'62696379636c655f6765617273',698 FROM categories WHERE reference_key=_utf8mb4 X'726f776572792d6d69656a736b6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'73757370656e73696f6e5f74726176656c',_utf8mb4 X'536b6f6b207a61776965737a656e6961',_utf8mb4 X'7b226964223a2273757370656e73696f6e5f74726176656c222c2274797065223a22696e7465676572222c22756e6974223a226d6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a302c226d6178223a3330307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'73757370656e73696f6e5f74726176656c',699 FROM categories WHERE reference_key=_utf8mb4 X'726f776572792d676f72736b6965';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'61737369737465645f72616e6765',_utf8mb4 X'44656b6c61726f77616e79207a617369c49967207773706f6d6167616e6961',_utf8mb4 X'7b226964223a2261737369737465645f72616e6765222c2274797065223a22696e7465676572222c22756e6974223a226b6d222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3335307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'61737369737465645f72616e6765',700 FROM categories WHERE reference_key=_utf8mb4 X'726f776572792d656c656b747279637a6e65';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'7265636f72645f7370656564',_utf8mb4 X'5072c499646b6fc59bc487206f62726f746f7761',_utf8mb4 X'7b226964223a227265636f72645f7370656564222c2274797065223a2273656c656374222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b22723333223a223333e28593206f62722e2f6d696e222c22723435223a223435206f62722e2f6d696e222c22723738223a223738206f62722e2f6d696e227d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'7265636f72645f7370656564',701 FROM categories WHERE reference_key=_utf8mb4 X'706c7974792d77696e796c6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'737472696e67735f636f756e74',_utf8mb4 X'4c69637a626120737472756e',_utf8mb4 X'7b226964223a22737472696e67735f636f756e74222c2274797065223a22696e7465676572222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a32347d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'737472696e67735f636f756e74',702 FROM categories WHERE reference_key=_utf8mb4 X'696e737472756d656e74792d737472756e6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6c6f6467696e675f6d696e5f6e6967687473',_utf8mb4 X'4d696e696d616c6e612064c58275676fc59bc48720706f62797475',_utf8mb4 X'7b226964223a226c6f6467696e675f6d696e5f6e6967687473222c2274797065223a22696e7465676572222c22756e6974223a226e6f6379222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3336357d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6c6f6467696e675f6d696e5f6e6967687473',703 FROM categories WHERE reference_key=_utf8mb4 X'6170617274616d656e74792d6b726f746b6f7465726d696e6f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'747269705f67726f75705f73697a65',_utf8mb4 X'4c69637a65626e6fc59bc487206772757079',_utf8mb4 X'7b226964223a22747269705f67726f75705f73697a65222c2274797065223a22696e7465676572222c22756e6974223a226f73c3b362222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3235307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'747269705f67726f75705f73697a65',704 FROM categories WHERE reference_key=_utf8mb4 X'7779636965637a6b692d6a65646e6f646e696f7765';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'646973687761736865725f73616665',_utf8mb4 X'4d6fc5bc6e61206d79c4872077207a6d797761726365',_utf8mb4 X'7b226964223a22646973687761736865725f73616665222c2274797065223a22626f6f6c65616e222c22756e6974223a6e756c6c2c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b7d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'646973687761736865725f73616665',705 FROM categories WHERE reference_key=_utf8mb4 X'636572616d696b612d757a79746b6f7761';

INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES (_utf8mb4 X'6275726e5f74696d65',_utf8mb4 X'437a61732070616c656e6961',_utf8mb4 X'7b226964223a226275726e5f74696d65222c2274797065223a22696e7465676572222c22756e6974223a2268222c226f7074696f6e73223a7b7d2c227265717569726564223a66616c73652c2272756c6573223a7b226d696e223a312c226d6178223a3530307d2c2264656661756c74223a6e756c6c2c2276697369626c65223a747275652c2263617264223a66616c73652c2266696c74657261626c65223a747275652c22646570656e64735f6f6e223a6e756c6c7d',NULL);

INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,_utf8mb4 X'6275726e5f74696d65',706 FROM categories WHERE reference_key=_utf8mb4 X'7377696563652d7265637a6e69652d726f62696f6e65';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d617a6f776965636b6965',_utf8mb4 X'6d617a6f776965636b6965',_utf8mb4 X'4d617a6f776965636b6965',_utf8mb4 X'726567696f6e',NULL,10,0,_utf8mb4 X'544552433a3134',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d776172737a617761',_utf8mb4 X'706f776961742d776172737a617761',_utf8mb4 X'576172737a61776120c2b7206d696173746f206e61207072617761636820706f7769617475',_utf8mb4 X'636f756e7479',parent.id,20,0,_utf8mb4 X'544552433a31343635',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d776172737a617761',_utf8mb4 X'676d696e612d776172737a617761',_utf8mb4 X'576172737a61776120c2b720676d696e61206d69656a736b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,30,0,_utf8mb4 X'544552433a31343635303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a617761';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'676d696e612d776172737a617761'
                SET target.reference_key=_utf8mb4 X'776172737a617761',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303131',
                target.reference_latitude=52.22977,target.reference_longitude=21.01178,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536313335',target.aliases=_utf8mb4 X'5b22572d7761222c22576172736177225d',target.popular=1
                WHERE target.slug=_utf8mb4 X'776172737a617761' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'63697479';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'776172737a617761',_utf8mb4 X'776172737a617761',_utf8mb4 X'576172737a617761',_utf8mb4 X'63697479',parent.id,40,1,_utf8mb4 X'544552433a31343635303131',52.22977,21.01178,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536313335',_utf8mb4 X'5b22572d7761222c22576172736177225d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776172737a617761',_utf8mb4 X'576172737a617761' FROM locations
        WHERE reference_key=_utf8mb4 X'776172737a617761' AND slug=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'77207761',_utf8mb4 X'572d7761' FROM locations
        WHERE reference_key=_utf8mb4 X'776172737a617761' AND slug=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776172736177',_utf8mb4 X'576172736177' FROM locations
        WHERE reference_key=_utf8mb4 X'776172737a617761' AND slug=_utf8mb4 X'776172737a617761';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'62656d6f776f',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303238',
                target.reference_latitude=52.2546,target.reference_longitude=20.90844,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736323531',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'62656d6f776f' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'62656d6f776f',_utf8mb4 X'62656d6f776f',_utf8mb4 X'42656d6f776f',_utf8mb4 X'6469737472696374',parent.id,50,0,_utf8mb4 X'544552433a31343635303238',52.2546,20.90844,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736323531',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'62656d6f776f',_utf8mb4 X'42656d6f776f' FROM locations
        WHERE reference_key=_utf8mb4 X'62656d6f776f' AND slug=_utf8mb4 X'62656d6f776f';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'6269616c6f6c656b61',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303338',
                target.reference_latitude=52.32127,target.reference_longitude=20.97204,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736313033',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'6269616c6f6c656b61' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6269616c6f6c656b61',_utf8mb4 X'6269616c6f6c656b61',_utf8mb4 X'426961c5826fc582c4996b61',_utf8mb4 X'6469737472696374',parent.id,60,0,_utf8mb4 X'544552433a31343635303338',52.32127,20.97204,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736313033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6269616c6f6c656b61',_utf8mb4 X'426961c5826fc582c4996b61' FROM locations
        WHERE reference_key=_utf8mb4 X'6269616c6f6c656b61' AND slug=_utf8mb4 X'6269616c6f6c656b61';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'6269656c616e79',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303438',
                target.reference_latitude=52.29242,target.reference_longitude=20.93531,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736303239',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'6269656c616e79' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6269656c616e79',_utf8mb4 X'6269656c616e79',_utf8mb4 X'4269656c616e79',_utf8mb4 X'6469737472696374',parent.id,70,0,_utf8mb4 X'544552433a31343635303438',52.29242,20.93531,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736303239',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6269656c616e79',_utf8mb4 X'4269656c616e79' FROM locations
        WHERE reference_key=_utf8mb4 X'6269656c616e79' AND slug=_utf8mb4 X'6269656c616e79';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'6d6f6b6f746f77',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303538',
                target.reference_latitude=52.1934,target.reference_longitude=21.03487,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634343834',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'6d6f6b6f746f77' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d6f6b6f746f77',_utf8mb4 X'6d6f6b6f746f77',_utf8mb4 X'4d6f6b6f74c3b377',_utf8mb4 X'6469737472696374',parent.id,80,1,_utf8mb4 X'544552433a31343635303538',52.1934,21.03487,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634343834',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d6f6b6f746f77',_utf8mb4 X'4d6f6b6f74c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6d6f6b6f746f77' AND slug=_utf8mb4 X'6d6f6b6f746f77';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'6f63686f7461',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303638',
                target.reference_latitude=52.22096,target.reference_longitude=20.98526,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633343432',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'6f63686f7461' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f63686f7461',_utf8mb4 X'6f63686f7461',_utf8mb4 X'4f63686f7461',_utf8mb4 X'6469737472696374',parent.id,90,0,_utf8mb4 X'544552433a31343635303638',52.22096,20.98526,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633343432',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f63686f7461',_utf8mb4 X'4f63686f7461' FROM locations
        WHERE reference_key=_utf8mb4 X'6f63686f7461' AND slug=_utf8mb4 X'6f63686f7461';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'70726167612d706f6c75646e6965',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303738',
                target.reference_latitude=52.24424,target.reference_longitude=21.08545,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333438',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'70726167612d706f6c75646e6965' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'70726167612d706f6c75646e6965',_utf8mb4 X'70726167612d706f6c75646e6965',_utf8mb4 X'50726167612d506fc58275646e6965',_utf8mb4 X'6469737472696374',parent.id,100,0,_utf8mb4 X'544552433a31343635303738',52.24424,21.08545,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333438',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'707261676120706f6c75646e6965',_utf8mb4 X'50726167612d506fc58275646e6965' FROM locations
        WHERE reference_key=_utf8mb4 X'70726167612d706f6c75646e6965' AND slug=_utf8mb4 X'70726167612d706f6c75646e6965';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'70726167612d706f6c6e6f63',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303838',
                target.reference_latitude=52.25443,target.reference_longitude=21.03472,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333437',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'70726167612d706f6c6e6f63' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'70726167612d706f6c6e6f63',_utf8mb4 X'70726167612d706f6c6e6f63',_utf8mb4 X'50726167612d50c3b3c5826e6f63',_utf8mb4 X'6469737472696374',parent.id,110,0,_utf8mb4 X'544552433a31343635303838',52.25443,21.03472,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333437',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'707261676120706f6c6e6f63',_utf8mb4 X'50726167612d50c3b3c5826e6f63' FROM locations
        WHERE reference_key=_utf8mb4 X'70726167612d706f6c6e6f63' AND slug=_utf8mb4 X'70726167612d706f6c6e6f63';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'72656d626572746f77',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635303938',
                target.reference_latitude=52.26059,target.reference_longitude=21.16355,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630353033',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'72656d626572746f77' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'72656d626572746f77',_utf8mb4 X'72656d626572746f77',_utf8mb4 X'52656d62657274c3b377',_utf8mb4 X'6469737472696374',parent.id,120,0,_utf8mb4 X'544552433a31343635303938',52.26059,21.16355,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630353033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'72656d626572746f77',_utf8mb4 X'52656d62657274c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'72656d626572746f77' AND slug=_utf8mb4 X'72656d626572746f77';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'73726f646d696573636965',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313038',
                target.reference_latitude=52.22904,target.reference_longitude=21.01644,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538343730',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'73726f646d696573636965' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'73726f646d696573636965',_utf8mb4 X'73726f646d696573636965',_utf8mb4 X'c59a72c3b3646d6965c59b636965',_utf8mb4 X'6469737472696374',parent.id,130,1,_utf8mb4 X'544552433a31343635313038',52.22904,21.01644,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538343730',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'73726f646d696573636965',_utf8mb4 X'c59a72c3b3646d6965c59b636965' FROM locations
        WHERE reference_key=_utf8mb4 X'73726f646d696573636965' AND slug=_utf8mb4 X'73726f646d696573636965';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'746172676f77656b',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313138',
                target.reference_latitude=52.29185,target.reference_longitude=21.04845,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373537303635',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'746172676f77656b' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'746172676f77656b',_utf8mb4 X'746172676f77656b',_utf8mb4 X'54617267c3b377656b',_utf8mb4 X'6469737472696374',parent.id,140,0,_utf8mb4 X'544552433a31343635313138',52.29185,21.04845,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373537303635',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'746172676f77656b',_utf8mb4 X'54617267c3b377656b' FROM locations
        WHERE reference_key=_utf8mb4 X'746172676f77656b' AND slug=_utf8mb4 X'746172676f77656b';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'7572737573',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313238',
                target.reference_latitude=52.19517,target.reference_longitude=20.88419,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536333230',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'7572737573' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7572737573',_utf8mb4 X'7572737573',_utf8mb4 X'5572737573',_utf8mb4 X'6469737472696374',parent.id,150,0,_utf8mb4 X'544552433a31343635313238',52.19517,20.88419,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536333230',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7572737573',_utf8mb4 X'5572737573' FROM locations
        WHERE reference_key=_utf8mb4 X'7572737573' AND slug=_utf8mb4 X'7572737573';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'757273796e6f77',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313338',
                target.reference_latitude=52.15051,target.reference_longitude=21.05041,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333236',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'757273796e6f77' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'757273796e6f77',_utf8mb4 X'757273796e6f77',_utf8mb4 X'557273796ec3b377',_utf8mb4 X'6469737472696374',parent.id,160,1,_utf8mb4 X'544552433a31343635313338',52.15051,21.05041,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36353435333236',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'757273796e6f77',_utf8mb4 X'557273796ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'757273796e6f77' AND slug=_utf8mb4 X'757273796e6f77';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'7761776572',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313438',
                target.reference_latitude=52.19656,target.reference_longitude=21.17752,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536303932',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'7761776572' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7761776572',_utf8mb4 X'7761776572',_utf8mb4 X'5761776572',_utf8mb4 X'6469737472696374',parent.id,170,0,_utf8mb4 X'544552433a31343635313438',52.19656,21.17752,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536303932',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7761776572',_utf8mb4 X'5761776572' FROM locations
        WHERE reference_key=_utf8mb4 X'7761776572' AND slug=_utf8mb4 X'7761776572';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'7765736f6c61',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313538',
                target.reference_latitude=52.25451,target.reference_longitude=21.22407,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536303034',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'7765736f6c61' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7765736f6c61',_utf8mb4 X'7765736f6c61',_utf8mb4 X'5765736fc58261',_utf8mb4 X'6469737472696374',parent.id,180,0,_utf8mb4 X'544552433a31343635313538',52.25451,21.22407,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536303034',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7765736f6c61',_utf8mb4 X'5765736fc58261' FROM locations
        WHERE reference_key=_utf8mb4 X'7765736f6c61' AND slug=_utf8mb4 X'7765736f6c61';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'77696c616e6f77',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313638',
                target.reference_latitude=52.16311,target.reference_longitude=21.08748,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535373236',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'77696c616e6f77' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'77696c616e6f77',_utf8mb4 X'77696c616e6f77',_utf8mb4 X'57696c616ec3b377',_utf8mb4 X'6469737472696374',parent.id,190,0,_utf8mb4 X'544552433a31343635313638',52.16311,21.08748,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535373236',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'77696c616e6f77',_utf8mb4 X'57696c616ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'77696c616e6f77' AND slug=_utf8mb4 X'77696c616e6f77';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'776c6f636879',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313738',
                target.reference_latitude=52.17941,target.reference_longitude=20.94612,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535343735',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'776c6f636879' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'776c6f636879',_utf8mb4 X'776c6f636879',_utf8mb4 X'57c5826f636879',_utf8mb4 X'6469737472696374',parent.id,200,0,_utf8mb4 X'544552433a31343635313738',52.17941,20.94612,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535343735',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776c6f636879',_utf8mb4 X'57c5826f636879' FROM locations
        WHERE reference_key=_utf8mb4 X'776c6f636879' AND slug=_utf8mb4 X'776c6f636879';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'776f6c61',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313838',
                target.reference_latitude=52.23477,target.reference_longitude=20.96004,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535333330',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'776f6c61' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'776f6c61',_utf8mb4 X'776f6c61',_utf8mb4 X'576f6c61',_utf8mb4 X'6469737472696374',parent.id,210,1,_utf8mb4 X'544552433a31343635313838',52.23477,20.96004,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535333330',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776f6c61',_utf8mb4 X'576f6c61' FROM locations
        WHERE reference_key=_utf8mb4 X'776f6c61' AND slug=_utf8mb4 X'776f6c61';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'776172737a617761'
                SET target.reference_key=_utf8mb4 X'7a6f6c69626f727a',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'544552433a31343635313938',
                target.reference_latitude=52.26896,target.reference_longitude=20.98644,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533313432',target.aliases=_utf8mb4 X'5b5d',target.popular=0
                WHERE target.slug=_utf8mb4 X'7a6f6c69626f727a' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'6469737472696374';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a6f6c69626f727a',_utf8mb4 X'7a6f6c69626f727a',_utf8mb4 X'c5bb6f6c69626f727a',_utf8mb4 X'6469737472696374',parent.id,220,0,_utf8mb4 X'544552433a31343635313938',52.26896,20.98644,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533313432',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'776172737a617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a6f6c69626f727a',_utf8mb4 X'c5bb6f6c69626f727a' FROM locations
        WHERE reference_key=_utf8mb4 X'7a6f6c69626f727a' AND slug=_utf8mb4 X'7a6f6c69626f727a';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d6f74776f636b69',_utf8mb4 X'706f776961742d6f74776f636b69',_utf8mb4 X'506f77696174206f74776f636b69',_utf8mb4 X'636f756e7479',parent.id,230,0,_utf8mb4 X'544552433a31343137',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6a6f7a65666f77',_utf8mb4 X'676d696e612d6a6f7a65666f77',_utf8mb4 X'476d696e61204ac3b37a6566c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,240,0,_utf8mb4 X'544552433a31343137303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a6f7a65666f77',_utf8mb4 X'6a6f7a65666f77',_utf8mb4 X'4ac3b37a6566c3b377',_utf8mb4 X'746f776e',parent.id,250,0,_utf8mb4 X'53494d433a30393230343034',52.13707,21.23589,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639393831',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6a6f7a65666f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a6f7a65666f77',_utf8mb4 X'4ac3b37a6566c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6a6f7a65666f77' AND slug=_utf8mb4 X'6a6f7a65666f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d7a79726172646f77736b69',_utf8mb4 X'706f776961742d7a79726172646f77736b69',_utf8mb4 X'506f7769617420c5bc79726172646f77736b69',_utf8mb4 X'636f756e7479',parent.id,260,0,_utf8mb4 X'544552433a31343338',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a79726172646f77',_utf8mb4 X'676d696e612d7a79726172646f77',_utf8mb4 X'476d696e6120c5bb7972617264c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,270,0,_utf8mb4 X'544552433a31343338303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7a79726172646f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a79726172646f77',_utf8mb4 X'7a79726172646f77',_utf8mb4 X'c5bb7972617264c3b377',_utf8mb4 X'746f776e',parent.id,280,0,_utf8mb4 X'53494d433a30393737323130',52.0488,20.44599,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373532393637',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a79726172646f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a79726172646f77',_utf8mb4 X'c5bb7972617264c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'7a79726172646f77' AND slug=_utf8mb4 X'7a79726172646f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69',_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69',_utf8mb4 X'506f7769617420776172737a6177736b69207a6163686f646e69',_utf8mb4 X'636f756e7479',parent.id,290,0,_utf8mb4 X'544552433a31343332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d73746172652d626162696365',_utf8mb4 X'676d696e612d73746172652d626162696365',_utf8mb4 X'476d696e6120537461726520426162696365',_utf8mb4 X'6d756e69636970616c697479',parent.id,300,0,_utf8mb4 X'544552433a31343332303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a69656c6f6e6b692d77696573',_utf8mb4 X'7a69656c6f6e6b692d77696573',_utf8mb4 X'5a69656c6f6e6b692d576965c59b',_utf8mb4 X'76696c6c616765',parent.id,310,0,_utf8mb4 X'53494d433a30303039303630',52.25329,20.80613,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533323636',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d73746172652d626162696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a69656c6f6e6b692077696573',_utf8mb4 X'5a69656c6f6e6b692d576965c59b' FROM locations
        WHERE reference_key=_utf8mb4 X'7a69656c6f6e6b692d77696573' AND slug=_utf8mb4 X'7a69656c6f6e6b692d77696573';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d776f6c6f6d696e736b69',_utf8mb4 X'706f776961742d776f6c6f6d696e736b69',_utf8mb4 X'506f7769617420776fc5826f6d69c584736b69',_utf8mb4 X'636f756e7479',parent.id,320,0,_utf8mb4 X'544552433a31343334',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a69656c6f6e6b61',_utf8mb4 X'676d696e612d7a69656c6f6e6b61',_utf8mb4 X'476d696e61205a69656c6f6e6b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,330,0,_utf8mb4 X'544552433a31343334303431',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a69656c6f6e6b61',_utf8mb4 X'7a69656c6f6e6b61',_utf8mb4 X'5a69656c6f6e6b61',_utf8mb4 X'746f776e',parent.id,340,0,_utf8mb4 X'53494d433a30393231393730',52.30376,21.16018,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533323736',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a69656c6f6e6b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a69656c6f6e6b61',_utf8mb4 X'5a69656c6f6e6b61' FROM locations
        WHERE reference_key=_utf8mb4 X'7a69656c6f6e6b61' AND slug=_utf8mb4 X'7a69656c6f6e6b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d70756c7475736b69',_utf8mb4 X'706f776961742d70756c7475736b69',_utf8mb4 X'506f77696174207075c5827475736b69',_utf8mb4 X'636f756e7479',parent.id,350,0,_utf8mb4 X'544552433a31343234',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a61746f7279',_utf8mb4 X'676d696e612d7a61746f7279',_utf8mb4 X'476d696e61205a61746f7279',_utf8mb4 X'6d756e69636970616c697479',parent.id,360,0,_utf8mb4 X'544552433a31343234303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d70756c7475736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a61746f7279',_utf8mb4 X'7a61746f7279',_utf8mb4 X'5a61746f7279',_utf8mb4 X'76696c6c616765',parent.id,370,0,_utf8mb4 X'53494d433a30353234313537',52.59929,21.18258,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533373032',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a61746f7279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a61746f7279',_utf8mb4 X'5a61746f7279' FROM locations
        WHERE reference_key=_utf8mb4 X'7a61746f7279' AND slug=_utf8mb4 X'7a61746f7279';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d7069617365637a796e736b69',_utf8mb4 X'706f776961742d7069617365637a796e736b69',_utf8mb4 X'506f77696174207069617365637a79c584736b69',_utf8mb4 X'636f756e7479',parent.id,380,0,_utf8mb4 X'544552433a31343138',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7069617365637a6e6f',_utf8mb4 X'676d696e612d7069617365637a6e6f',_utf8mb4 X'476d696e61205069617365637a6e6f',_utf8mb4 X'6d756e69636970616c697479',parent.id,390,0,_utf8mb4 X'544552433a31343138303433',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a616c657369652d676f726e65',_utf8mb4 X'7a616c657369652d676f726e65',_utf8mb4 X'5a616c657369652047c3b3726e65',_utf8mb4 X'76696c6c616765',parent.id,400,0,_utf8mb4 X'53494d433a30303036363137',52.02768,21.03659,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373533393535',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a616c6573696520676f726e65',_utf8mb4 X'5a616c657369652047c3b3726e65' FROM locations
        WHERE reference_key=_utf8mb4 X'7a616c657369652d676f726e65' AND slug=_utf8mb4 X'7a616c657369652d676f726e65';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d6e6f776f64776f72736b69',_utf8mb4 X'706f776961742d6e6f776f64776f72736b69',_utf8mb4 X'506f77696174206e6f776f64776f72736b69',_utf8mb4 X'636f756e7479',parent.id,410,0,_utf8mb4 X'544552433a31343134',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a616b726f637a796d',_utf8mb4 X'676d696e612d7a616b726f637a796d',_utf8mb4 X'476d696e61205a616b726f637a796d',_utf8mb4 X'6d756e69636970616c697479',parent.id,420,0,_utf8mb4 X'544552433a31343134303633',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6e6f776f64776f72736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a616b726f637a796d',_utf8mb4 X'7a616b726f637a796d',_utf8mb4 X'5a616b726f637a796d',_utf8mb4 X'746f776e',parent.id,430,0,_utf8mb4 X'53494d433a30393231383639',52.43351,20.61207,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534303639',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a616b726f637a796d';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a616b726f637a796d',_utf8mb4 X'5a616b726f637a796d' FROM locations
        WHERE reference_key=_utf8mb4 X'7a616b726f637a796d' AND slug=_utf8mb4 X'7a616b726f637a796d';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d7779737a6b6f77736b69',_utf8mb4 X'706f776961742d7779737a6b6f77736b69',_utf8mb4 X'506f77696174207779737a6b6f77736b69',_utf8mb4 X'636f756e7479',parent.id,440,0,_utf8mb4 X'544552433a31343335',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a6162726f647a6965',_utf8mb4 X'676d696e612d7a6162726f647a6965',_utf8mb4 X'476d696e61205a6162726f647a6965',_utf8mb4 X'6d756e69636970616c697479',parent.id,450,0,_utf8mb4 X'544552433a31343335303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7779737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a6162726f647a6965',_utf8mb4 X'7a6162726f647a6965',_utf8mb4 X'5a6162726f647a6965',_utf8mb4 X'76696c6c616765',parent.id,460,0,_utf8mb4 X'53494d433a30353233363839',52.51034,21.4184,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534323831',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a6162726f647a6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a6162726f647a6965',_utf8mb4 X'5a6162726f647a6965' FROM locations
        WHERE reference_key=_utf8mb4 X'7a6162726f647a6965' AND slug=_utf8mb4 X'7a6162726f647a6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a61626b69',_utf8mb4 X'676d696e612d7a61626b69',_utf8mb4 X'476d696e61205ac485626b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,470,0,_utf8mb4 X'544552433a31343334303331',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'676d696e612d7a61626b69'
                SET target.reference_key=_utf8mb4 X'7a61626b69',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'53494d433a30393231393538',
                target.reference_latitude=52.29271,target.reference_longitude=21.10539,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534333531',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'7a61626b69' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'746f776e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a61626b69',_utf8mb4 X'7a61626b69',_utf8mb4 X'5ac485626b69',_utf8mb4 X'746f776e',parent.id,480,1,_utf8mb4 X'53494d433a30393231393538',52.29271,21.10539,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534333531',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a61626b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a61626b69',_utf8mb4 X'5ac485626b69' FROM locations
        WHERE reference_key=_utf8mb4 X'7a61626b69' AND slug=_utf8mb4 X'7a61626b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d67726f647a69736b69',_utf8mb4 X'706f776961742d67726f647a69736b69',_utf8mb4 X'506f776961742067726f647a69736b69',_utf8mb4 X'636f756e7479',parent.id,490,0,_utf8mb4 X'544552433a31343035',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7a616269612d776f6c61',_utf8mb4 X'676d696e612d7a616269612d776f6c61',_utf8mb4 X'476d696e6120c5bb6162696120576f6c61',_utf8mb4 X'6d756e69636970616c697479',parent.id,500,0,_utf8mb4 X'544552433a31343035303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f647a69736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7a616269612d776f6c61',_utf8mb4 X'7a616269612d776f6c61',_utf8mb4 X'c5bb6162696120576f6c61',_utf8mb4 X'76696c6c616765',parent.id,510,0,_utf8mb4 X'53494d433a30373430383134',52.03169,20.69112,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534333836',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7a616269612d776f6c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7a6162696120776f6c61',_utf8mb4 X'c5bb6162696120576f6c61' FROM locations
        WHERE reference_key=_utf8mb4 X'7a616269612d776f6c61' AND slug=_utf8mb4 X'7a616269612d776f6c61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7779737a6b6f77',_utf8mb4 X'676d696e612d7779737a6b6f77',_utf8mb4 X'476d696e61205779737a6bc3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,520,0,_utf8mb4 X'544552433a31343335303533',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7779737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7779737a6b6f77',_utf8mb4 X'7779737a6b6f77',_utf8mb4 X'5779737a6bc3b377',_utf8mb4 X'746f776e',parent.id,530,0,_utf8mb4 X'53494d433a30393636343730',52.59278,21.4584,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534343534',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7779737a6b6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7779737a6b6f77',_utf8mb4 X'5779737a6bc3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'7779737a6b6f77' AND slug=_utf8mb4 X'7779737a6b6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d776f6c6f6d696e',_utf8mb4 X'676d696e612d776f6c6f6d696e',_utf8mb4 X'476d696e6120576fc5826f6d696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,540,0,_utf8mb4 X'544552433a31343334313233',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'776f6c6f6d696e',_utf8mb4 X'776f6c6f6d696e',_utf8mb4 X'576fc5826f6d696e',_utf8mb4 X'746f776e',parent.id,550,1,_utf8mb4 X'53494d433a30393231373932',52.34006,21.24207,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373534383030',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d776f6c6f6d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776f6c6f6d696e',_utf8mb4 X'576fc5826f6d696e' FROM locations
        WHERE reference_key=_utf8mb4 X'776f6c6f6d696e' AND slug=_utf8mb4 X'776f6c6f6d696e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d676172776f6c696e736b69',_utf8mb4 X'706f776961742d676172776f6c696e736b69',_utf8mb4 X'506f7769617420676172776f6c69c584736b69',_utf8mb4 X'636f756e7479',parent.id,560,0,_utf8mb4 X'544552433a31343033',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d676172776f6c696e',_utf8mb4 X'676d696e612d676172776f6c696e',_utf8mb4 X'476d696e6120476172776f6c696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,570,0,_utf8mb4 X'544552433a31343033303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d676172776f6c696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'776f6c612d7265626b6f77736b61',_utf8mb4 X'776f6c612d7265626b6f77736b61',_utf8mb4 X'576f6c612052c499626b6f77736b61',_utf8mb4 X'76696c6c616765',parent.id,580,0,_utf8mb4 X'53494d433a30363731343733',51.90181,21.55818,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535313535',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676172776f6c696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'776f6c61207265626b6f77736b61',_utf8mb4 X'576f6c612052c499626b6f77736b61' FROM locations
        WHERE reference_key=_utf8mb4 X'776f6c612d7265626b6f77736b61' AND slug=_utf8mb4 X'776f6c612d7265626b6f77736b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7769736b69746b69',_utf8mb4 X'676d696e612d7769736b69746b69',_utf8mb4 X'476d696e61205769736b69746b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,590,0,_utf8mb4 X'544552433a31343338303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7a79726172646f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7769736b69746b69',_utf8mb4 X'7769736b69746b69',_utf8mb4 X'5769736b69746b69',_utf8mb4 X'76696c6c616765',parent.id,600,0,_utf8mb4 X'53494d433a30373339363536',52.08831,20.38708,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535353934',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769736b69746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7769736b69746b69',_utf8mb4 X'5769736b69746b69' FROM locations
        WHERE reference_key=_utf8mb4 X'7769736b69746b69' AND slug=_utf8mb4 X'7769736b69746b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d77696e6e696361',_utf8mb4 X'676d696e612d77696e6e696361',_utf8mb4 X'476d696e612057696e6e696361',_utf8mb4 X'6d756e69636970616c697479',parent.id,610,0,_utf8mb4 X'544552433a31343234303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d70756c7475736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'77696e6e696361',_utf8mb4 X'77696e6e696361',_utf8mb4 X'57696e6e696361',_utf8mb4 X'76696c6c616765',parent.id,620,0,_utf8mb4 X'53494d433a30313239343834',52.64306,20.94114,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535363039',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d77696e6e696361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'77696e6e696361',_utf8mb4 X'57696e6e696361' FROM locations
        WHERE reference_key=_utf8mb4 X'77696e6e696361' AND slug=_utf8mb4 X'77696e6e696361';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d6c6567696f6e6f77736b69',_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69',_utf8mb4 X'506f77696174206c6567696f6e6f77736b69',_utf8mb4 X'636f756e7479',parent.id,630,0,_utf8mb4 X'544552433a31343038',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7769656c69737a6577',_utf8mb4 X'676d696e612d7769656c69737a6577',_utf8mb4 X'476d696e61205769656c69737a6577',_utf8mb4 X'6d756e69636970616c697479',parent.id,640,0,_utf8mb4 X'544552433a31343038303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7769656c69737a6577',_utf8mb4 X'7769656c69737a6577',_utf8mb4 X'5769656c69737a6577',_utf8mb4 X'76696c6c616765',parent.id,650,0,_utf8mb4 X'53494d433a30303038363339',52.4513,20.96827,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535383836',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769656c69737a6577';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7769656c69737a6577',_utf8mb4 X'5769656c69737a6577' FROM locations
        WHERE reference_key=_utf8mb4 X'7769656c69737a6577' AND slug=_utf8mb4 X'7769656c69737a6577';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7769617a6f776e61',_utf8mb4 X'676d696e612d7769617a6f776e61',_utf8mb4 X'476d696e61205769c4857a6f776e61',_utf8mb4 X'6d756e69636970616c697479',parent.id,660,0,_utf8mb4 X'544552433a31343137303832',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7769617a6f776e61',_utf8mb4 X'7769617a6f776e61',_utf8mb4 X'5769c4857a6f776e61',_utf8mb4 X'76696c6c616765',parent.id,670,0,_utf8mb4 X'53494d433a30303130313030',52.17056,21.2915,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373535393634',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769617a6f776e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7769617a6f776e61',_utf8mb4 X'5769c4857a6f776e61' FROM locations
        WHERE reference_key=_utf8mb4 X'7769617a6f776e61' AND slug=_utf8mb4 X'7769617a6f776e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d697a6162656c696e',_utf8mb4 X'676d696e612d697a6162656c696e',_utf8mb4 X'476d696e6120497a6162656c696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,680,0,_utf8mb4 X'544552433a31343332303232',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'747275736b6177',_utf8mb4 X'747275736b6177',_utf8mb4 X'547275736b6177',_utf8mb4 X'76696c6c616765',parent.id,690,0,_utf8mb4 X'53494d433a30303038393933',52.30124,20.78244,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536373639',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d697a6162656c696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'747275736b6177',_utf8mb4 X'547275736b6177' FROM locations
        WHERE reference_key=_utf8mb4 X'747275736b6177' AND slug=_utf8mb4 X'747275736b6177';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d70696c617761',_utf8mb4 X'676d696e612d70696c617761',_utf8mb4 X'476d696e612050696c617761',_utf8mb4 X'6d756e69636970616c697479',parent.id,700,0,_utf8mb4 X'544552433a31343033313033',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d676172776f6c696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'747261626b69',_utf8mb4 X'747261626b69',_utf8mb4 X'5472c485626b69',_utf8mb4 X'76696c6c616765',parent.id,710,0,_utf8mb4 X'53494d433a30363834303130',51.94792,21.59929,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536383235',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d70696c617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'747261626b69',_utf8mb4 X'5472c485626b69' FROM locations
        WHERE reference_key=_utf8mb4 X'747261626b69' AND slug=_utf8mb4 X'747261626b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d746c75737a637a',_utf8mb4 X'676d696e612d746c75737a637a',_utf8mb4 X'476d696e612054c58275737a637a',_utf8mb4 X'6d756e69636970616c697479',parent.id,720,0,_utf8mb4 X'544552433a31343334313133',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'746c75737a637a',_utf8mb4 X'746c75737a637a',_utf8mb4 X'54c58275737a637a',_utf8mb4 X'746f776e',parent.id,730,0,_utf8mb4 X'53494d433a30393636343431',52.43058,21.43561,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373536393139',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d746c75737a637a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'746c75737a637a',_utf8mb4 X'54c58275737a637a' FROM locations
        WHERE reference_key=_utf8mb4 X'746c75737a637a' AND slug=_utf8mb4 X'746c75737a637a';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d746172637a796e',_utf8mb4 X'676d696e612d746172637a796e',_utf8mb4 X'476d696e6120546172637a796e',_utf8mb4 X'6d756e69636970616c697479',parent.id,740,0,_utf8mb4 X'544552433a31343138303633',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'746172637a796e',_utf8mb4 X'746172637a796e',_utf8mb4 X'546172637a796e',_utf8mb4 X'746f776e',parent.id,750,0,_utf8mb4 X'53494d433a30303039343738',51.98197,20.83394,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373537303731',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d746172637a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'746172637a796e',_utf8mb4 X'546172637a796e' FROM locations
        WHERE reference_key=_utf8mb4 X'746172637a796e' AND slug=_utf8mb4 X'746172637a796e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d67726f6a65636b69',_utf8mb4 X'706f776961742d67726f6a65636b69',_utf8mb4 X'506f77696174206772c3b36a65636b69',_utf8mb4 X'636f756e7479',parent.id,760,0,_utf8mb4 X'544552433a31343036',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6368796e6f77',_utf8mb4 X'676d696e612d6368796e6f77',_utf8mb4 X'476d696e61204368796ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,770,0,_utf8mb4 X'544552433a31343036303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f6a65636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'73756c6b6f77696365',_utf8mb4 X'73756c6b6f77696365',_utf8mb4 X'5375c5826b6f77696365',_utf8mb4 X'76696c6c616765',parent.id,780,0,_utf8mb4 X'53494d433a30363136383630',51.9231,21.08929,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373537373832',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6368796e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'73756c6b6f77696365',_utf8mb4 X'5375c5826b6f77696365' FROM locations
        WHERE reference_key=_utf8mb4 X'73756c6b6f77696365' AND slug=_utf8mb4 X'73756c6b6f77696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d6d696e736b69',_utf8mb4 X'706f776961742d6d696e736b69',_utf8mb4 X'506f77696174206d69c584736b69',_utf8mb4 X'636f756e7479',parent.id,790,0,_utf8mb4 X'544552433a31343132',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d73756c656a6f77656b',_utf8mb4 X'676d696e612d73756c656a6f77656b',_utf8mb4 X'476d696e612053756c656ac3b377656b',_utf8mb4 X'6d756e69636970616c697479',parent.id,800,0,_utf8mb4 X'544552433a31343132313531',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'73756c656a6f77656b',_utf8mb4 X'73756c656a6f77656b',_utf8mb4 X'53756c656ac3b377656b',_utf8mb4 X'746f776e',parent.id,810,0,_utf8mb4 X'53494d433a30393231363638',52.25221,21.26902,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373537383039',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d73756c656a6f77656b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'73756c656a6f77656b',_utf8mb4 X'53756c656ac3b377656b' FROM locations
        WHERE reference_key=_utf8mb4 X'73756c656a6f77656b' AND slug=_utf8mb4 X'73756c656a6f77656b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7374726163686f776b61',_utf8mb4 X'676d696e612d7374726163686f776b61',_utf8mb4 X'476d696e6120537472616368c3b3776b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,820,0,_utf8mb4 X'544552433a31343334313032',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7374726163686f776b61',_utf8mb4 X'7374726163686f776b61',_utf8mb4 X'537472616368c3b3776b61',_utf8mb4 X'76696c6c616765',parent.id,830,0,_utf8mb4 X'53494d433a30363932303936',52.42692,21.635,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538313033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7374726163686f776b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7374726163686f776b61',_utf8mb4 X'537472616368c3b3776b61' FROM locations
        WHERE reference_key=_utf8mb4 X'7374726163686f776b61' AND slug=_utf8mb4 X'7374726163686f776b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'73746172652d626162696365',_utf8mb4 X'73746172652d626162696365',_utf8mb4 X'537461726520426162696365',_utf8mb4 X'76696c6c616765',parent.id,840,0,_utf8mb4 X'53494d433a30303038393634',52.26028,20.83403,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538333433',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d73746172652d626162696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'737461726520626162696365',_utf8mb4 X'537461726520426162696365' FROM locations
        WHERE reference_key=_utf8mb4 X'73746172652d626162696365' AND slug=_utf8mb4 X'73746172652d626162696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6e6965706f726574',_utf8mb4 X'676d696e612d6e6965706f726574',_utf8mb4 X'476d696e61204e6965706f72c49974',_utf8mb4 X'6d756e69636970616c697479',parent.id,850,0,_utf8mb4 X'544552433a31343038303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7374616e69736c61776f772d6472756769',_utf8mb4 X'7374616e69736c61776f772d6472756769',_utf8mb4 X'5374616e6973c5826177c3b377204472756769',_utf8mb4 X'76696c6c616765',parent.id,860,0,_utf8mb4 X'53494d433a30303035363837',52.41106,20.96397,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538343133',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e6965706f726574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7374616e69736c61776f77206472756769',_utf8mb4 X'5374616e6973c5826177c3b377204472756769' FROM locations
        WHERE reference_key=_utf8mb4 X'7374616e69736c61776f772d6472756769' AND slug=_utf8mb4 X'7374616e69736c61776f772d6472756769';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7374616e69736c61776f772d7069657277737a79',_utf8mb4 X'7374616e69736c61776f772d7069657277737a79',_utf8mb4 X'5374616e6973c5826177c3b377205069657277737a79',_utf8mb4 X'76696c6c616765',parent.id,870,0,_utf8mb4 X'53494d433a30303035363933',52.37485,21.05184,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538343135',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e6965706f726574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7374616e69736c61776f77207069657277737a79',_utf8mb4 X'5374616e6973c5826177c3b377205069657277737a79' FROM locations
        WHERE reference_key=_utf8mb4 X'7374616e69736c61776f772d7069657277737a79' AND slug=_utf8mb4 X'7374616e69736c61776f772d7069657277737a79';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7374616e69736c61776f77',_utf8mb4 X'676d696e612d7374616e69736c61776f77',_utf8mb4 X'476d696e61205374616e6973c5826177c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,880,0,_utf8mb4 X'544552433a31343132313432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7374616e69736c61776f77',_utf8mb4 X'7374616e69736c61776f77',_utf8mb4 X'5374616e6973c5826177c3b377',_utf8mb4 X'76696c6c616765',parent.id,890,0,_utf8mb4 X'53494d433a30363930313836',52.28937,21.54848,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538343136',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7374616e69736c61776f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7374616e69736c61776f77',_utf8mb4 X'5374616e6973c5826177c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'7374616e69736c61776f77' AND slug=_utf8mb4 X'7374616e69736c61776f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d736f6d69616e6b61',_utf8mb4 X'676d696e612d736f6d69616e6b61',_utf8mb4 X'476d696e6120536f6d69616e6b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,900,0,_utf8mb4 X'544552433a31343335303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7779737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'736f6d69616e6b61',_utf8mb4 X'736f6d69616e6b61',_utf8mb4 X'536f6d69616e6b61',_utf8mb4 X'76696c6c616765',parent.id,910,0,_utf8mb4 X'53494d433a30353230323833',52.56091,21.29339,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538353737',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d736f6d69616e6b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'736f6d69616e6b61',_utf8mb4 X'536f6d69616e6b61' FROM locations
        WHERE reference_key=_utf8mb4 X'736f6d69616e6b61' AND slug=_utf8mb4 X'736f6d69616e6b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d736f6269656e69652d6a657a696f7279',_utf8mb4 X'676d696e612d736f6269656e69652d6a657a696f7279',_utf8mb4 X'476d696e6120536f6269656e69652d4a657a696f7279',_utf8mb4 X'6d756e69636970616c697479',parent.id,920,0,_utf8mb4 X'544552433a31343137303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'736f6269656e69652d6a657a696f7279',_utf8mb4 X'736f6269656e69652d6a657a696f7279',_utf8mb4 X'536f6269656e69652d4a657a696f7279',_utf8mb4 X'76696c6c616765',parent.id,930,0,_utf8mb4 X'53494d433a30363837383736',51.93273,21.30335,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538373135',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d736f6269656e69652d6a657a696f7279';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'736f6269656e6965206a657a696f7279',_utf8mb4 X'536f6269656e69652d4a657a696f7279' FROM locations
        WHERE reference_key=_utf8mb4 X'736f6269656e69652d6a657a696f7279' AND slug=_utf8mb4 X'736f6269656e69652d6a657a696f7279';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7261647a796d696e',_utf8mb4 X'676d696e612d7261647a796d696e',_utf8mb4 X'476d696e61205261647a796d696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,940,0,_utf8mb4 X'544552433a31343334303933',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'736c75706e6f',_utf8mb4 X'736c75706e6f',_utf8mb4 X'53c58275706e6f',_utf8mb4 X'76696c6c616765',parent.id,950,0,_utf8mb4 X'53494d433a30303037383132',52.38409,21.15572,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373538383530',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261647a796d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'736c75706e6f',_utf8mb4 X'53c58275706e6f' FROM locations
        WHERE reference_key=_utf8mb4 X'736c75706e6f' AND slug=_utf8mb4 X'736c75706e6f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7365726f636b',_utf8mb4 X'676d696e612d7365726f636b',_utf8mb4 X'476d696e61205365726f636b',_utf8mb4 X'6d756e69636970616c697479',parent.id,960,0,_utf8mb4 X'544552433a31343038303433',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7365726f636b',_utf8mb4 X'7365726f636b',_utf8mb4 X'5365726f636b',_utf8mb4 X'746f776e',parent.id,970,0,_utf8mb4 X'53494d433a30393231363435',52.51036,21.0691,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373539343730',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7365726f636b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7365726f636b',_utf8mb4 X'5365726f636b' FROM locations
        WHERE reference_key=_utf8mb4 X'7365726f636b' AND slug=_utf8mb4 X'7365726f636b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d707275737a6b6f77736b69',_utf8mb4 X'706f776961742d707275737a6b6f77736b69',_utf8mb4 X'506f7769617420707275737a6b6f77736b69',_utf8mb4 X'636f756e7479',parent.id,980,0,_utf8mb4 X'544552433a31343231',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7261737a796e',_utf8mb4 X'676d696e612d7261737a796e',_utf8mb4 X'476d696e61205261737a796e',_utf8mb4 X'6d756e69636970616c697479',parent.id,990,0,_utf8mb4 X'544552433a31343231303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7279626965',_utf8mb4 X'7279626965',_utf8mb4 X'5279626965',_utf8mb4 X'76696c6c616765',parent.id,1000,0,_utf8mb4 X'53494d433a30303038303731',52.15229,20.93655,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373539393135',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261737a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7279626965',_utf8mb4 X'5279626965' FROM locations
        WHERE reference_key=_utf8mb4 X'7279626965' AND slug=_utf8mb4 X'7279626965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d696368616c6f77696365',_utf8mb4 X'676d696e612d6d696368616c6f77696365',_utf8mb4 X'476d696e61204d69636861c5826f77696365',_utf8mb4 X'6d756e69636970616c697479',parent.id,1010,0,_utf8mb4 X'544552433a31343231303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'726567756c79',_utf8mb4 X'726567756c79',_utf8mb4 X'52656775c58279',_utf8mb4 X'76696c6c616765',parent.id,1020,0,_utf8mb4 X'53494d433a30303035333030',52.17556,20.86398,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630353234',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696368616c6f77696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'726567756c79',_utf8mb4 X'52656775c58279' FROM locations
        WHERE reference_key=_utf8mb4 X'726567756c79' AND slug=_utf8mb4 X'726567756c79';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7261737a796e',_utf8mb4 X'7261737a796e',_utf8mb4 X'5261737a796e',_utf8mb4 X'76696c6c616765',parent.id,1030,0,_utf8mb4 X'53494d433a30303038303635',52.15603,20.9226,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630363037',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261737a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7261737a796e',_utf8mb4 X'5261737a796e' FROM locations
        WHERE reference_key=_utf8mb4 X'7261737a796e' AND slug=_utf8mb4 X'7261737a796e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7261647a796d696e',_utf8mb4 X'7261647a796d696e',_utf8mb4 X'5261647a796d696e',_utf8mb4 X'746f776e',parent.id,1040,0,_utf8mb4 X'53494d433a30393231353931',52.41592,21.18415,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630363834',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261647a796d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7261647a796d696e',_utf8mb4 X'5261647a796d696e' FROM locations
        WHERE reference_key=_utf8mb4 X'7261647a796d696e' AND slug=_utf8mb4 X'7261647a796d696e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7261647a69656a6f77696365',_utf8mb4 X'676d696e612d7261647a69656a6f77696365',_utf8mb4 X'476d696e61205261647a69656a6f77696365',_utf8mb4 X'6d756e69636970616c697479',parent.id,1050,0,_utf8mb4 X'544552433a31343338303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7a79726172646f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7261647a69656a6f77696365',_utf8mb4 X'7261647a69656a6f77696365',_utf8mb4 X'5261647a69656a6f77696365',_utf8mb4 X'76696c6c616765',parent.id,1060,0,_utf8mb4 X'53494d433a30373335343334',52.00834,20.5477,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630373131',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261647a69656a6f77696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7261647a69656a6f77696365',_utf8mb4 X'5261647a69656a6f77696365' FROM locations
        WHERE reference_key=_utf8mb4 X'7261647a69656a6f77696365' AND slug=_utf8mb4 X'7261647a69656a6f77696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7075737a637a612d6d617269616e736b61',_utf8mb4 X'676d696e612d7075737a637a612d6d617269616e736b61',_utf8mb4 X'476d696e61205075737a637a61204d61726961c584736b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,1070,0,_utf8mb4 X'544552433a31343338303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7a79726172646f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7075737a637a612d6d617269616e736b61',_utf8mb4 X'7075737a637a612d6d617269616e736b61',_utf8mb4 X'5075737a637a61204d61726961c584736b61',_utf8mb4 X'76696c6c616765',parent.id,1080,0,_utf8mb4 X'53494d433a30373334393636',51.97901,20.35037,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373630383932',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7075737a637a612d6d617269616e736b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7075737a637a61206d617269616e736b61',_utf8mb4 X'5075737a637a61204d61726961c584736b61' FROM locations
        WHERE reference_key=_utf8mb4 X'7075737a637a612d6d617269616e736b61' AND slug=_utf8mb4 X'7075737a637a612d6d617269616e736b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d707275737a6b6f77',_utf8mb4 X'676d696e612d707275737a6b6f77',_utf8mb4 X'476d696e6120507275737a6bc3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1090,0,_utf8mb4 X'544552433a31343231303231',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'676d696e612d707275737a6b6f77'
                SET target.reference_key=_utf8mb4 X'707275737a6b6f77',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'53494d433a30393231353130',
                target.reference_latitude=52.17072,target.reference_longitude=20.81214,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631323238',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'707275737a6b6f77' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'746f776e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'707275737a6b6f77',_utf8mb4 X'707275737a6b6f77',_utf8mb4 X'507275737a6bc3b377',_utf8mb4 X'746f776e',parent.id,1100,1,_utf8mb4 X'53494d433a30393231353130',52.17072,20.81214,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631323238',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d707275737a6b6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'707275737a6b6f77',_utf8mb4 X'507275737a6bc3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'707275737a6b6f77' AND slug=_utf8mb4 X'707275737a6b6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7072617a6d6f77',_utf8mb4 X'676d696e612d7072617a6d6f77',_utf8mb4 X'476d696e6120507261c5bc6dc3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1110,0,_utf8mb4 X'544552433a31343138303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7072617a6d6f77',_utf8mb4 X'7072617a6d6f77',_utf8mb4 X'507261c5bc6dc3b377',_utf8mb4 X'76696c6c616765',parent.id,1120,0,_utf8mb4 X'53494d433a30303037333830',51.9404,20.95479,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631333030',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7072617a6d6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7072617a6d6f77',_utf8mb4 X'507261c5bc6dc3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'7072617a6d6f77' AND slug=_utf8mb4 X'7072617a6d6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d706f6d696563686f77656b',_utf8mb4 X'676d696e612d706f6d696563686f77656b',_utf8mb4 X'476d696e6120506f6d69656368c3b377656b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1130,0,_utf8mb4 X'544552433a31343134303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6e6f776f64776f72736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f6d696563686f77656b',_utf8mb4 X'706f6d696563686f77656b',_utf8mb4 X'506f6d69656368c3b377656b',_utf8mb4 X'76696c6c616765',parent.id,1140,0,_utf8mb4 X'53494d433a30303036383630',52.47138,20.72923,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631353631',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d706f6d696563686f77656b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706f6d696563686f77656b',_utf8mb4 X'506f6d69656368c3b377656b' FROM locations
        WHERE reference_key=_utf8mb4 X'706f6d696563686f77656b' AND slug=_utf8mb4 X'706f6d696563686f77656b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d706f6b727a79776e696361',_utf8mb4 X'676d696e612d706f6b727a79776e696361',_utf8mb4 X'476d696e6120506f6b727a79776e696361',_utf8mb4 X'6d756e69636970616c697479',parent.id,1150,0,_utf8mb4 X'544552433a31343234303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d70756c7475736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f6b727a79776e696361',_utf8mb4 X'706f6b727a79776e696361',_utf8mb4 X'506f6b727a79776e696361',_utf8mb4 X'76696c6c616765',parent.id,1160,0,_utf8mb4 X'53494d433a30313232393135',52.62072,21.01925,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631363633',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d706f6b727a79776e696361';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706f6b727a79776e696361',_utf8mb4 X'506f6b727a79776e696361' FROM locations
        WHERE reference_key=_utf8mb4 X'706f6b727a79776e696361' AND slug=_utf8mb4 X'706f6b727a79776e696361';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d706f646b6f77612d6c65736e61',_utf8mb4 X'676d696e612d706f646b6f77612d6c65736e61',_utf8mb4 X'476d696e6120506f646b6f7761204c65c59b6e61',_utf8mb4 X'6d756e69636970616c697479',parent.id,1170,0,_utf8mb4 X'544552433a31343035303231',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f647a69736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f646b6f77612d6c65736e61',_utf8mb4 X'706f646b6f77612d6c65736e61',_utf8mb4 X'506f646b6f7761204c65c59b6e61',_utf8mb4 X'746f776e',parent.id,1180,0,_utf8mb4 X'53494d433a30393231353034',52.12237,20.72665,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631383738',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d706f646b6f77612d6c65736e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706f646b6f7761206c65736e61',_utf8mb4 X'506f646b6f7761204c65c59b6e61' FROM locations
        WHERE reference_key=_utf8mb4 X'706f646b6f77612d6c65736e61' AND slug=_utf8mb4 X'706f646b6f77612d6c65736e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d706e69657779',_utf8mb4 X'676d696e612d706e69657779',_utf8mb4 X'476d696e6120506e69657779',_utf8mb4 X'6d756e69636970616c697479',parent.id,1190,0,_utf8mb4 X'544552433a31343036303932',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f6a65636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706e69657779',_utf8mb4 X'706e69657779',_utf8mb4 X'506e69657779',_utf8mb4 X'76696c6c616765',parent.id,1200,0,_utf8mb4 X'53494d433a30363331353830',51.91468,20.74578,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373631393738',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d706e69657779';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706e69657779',_utf8mb4 X'506e69657779' FROM locations
        WHERE reference_key=_utf8mb4 X'706e69657779' AND slug=_utf8mb4 X'706e69657779';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d706c6f6e736b69',_utf8mb4 X'706f776961742d706c6f6e736b69',_utf8mb4 X'506f776961742070c5826fc584736b69',_utf8mb4 X'636f756e7479',parent.id,1210,0,_utf8mb4 X'544552433a31343230',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d706c6f6e736b',_utf8mb4 X'676d696e612d706c6f6e736b',_utf8mb4 X'476d696e612050c5826fc584736b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1220,0,_utf8mb4 X'544552433a31343230303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d706c6f6e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706c6f6e736b',_utf8mb4 X'706c6f6e736b',_utf8mb4 X'50c5826fc584736b',_utf8mb4 X'746f776e',parent.id,1230,0,_utf8mb4 X'53494d433a30393330383030',52.62348,20.37552,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632303231',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d706c6f6e736b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706c6f6e736b',_utf8mb4 X'50c5826fc584736b' FROM locations
        WHERE reference_key=_utf8mb4 X'706c6f6e736b' AND slug=_utf8mb4 X'706c6f6e736b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'70696c617761',_utf8mb4 X'70696c617761',_utf8mb4 X'50696c617761',_utf8mb4 X'746f776e',parent.id,1240,0,_utf8mb4 X'53494d433a30393735373533',51.95945,21.53089,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632323233',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d70696c617761';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'70696c617761',_utf8mb4 X'50696c617761' FROM locations
        WHERE reference_key=_utf8mb4 X'70696c617761' AND slug=_utf8mb4 X'70696c617761';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d70696173746f77',_utf8mb4 X'676d696e612d70696173746f77',_utf8mb4 X'476d696e61205069617374c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1250,0,_utf8mb4 X'544552433a31343231303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'70696173746f77',_utf8mb4 X'70696173746f77',_utf8mb4 X'5069617374c3b377',_utf8mb4 X'746f776e',parent.id,1260,0,_utf8mb4 X'53494d433a30393231343936',52.18435,20.83952,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632333831',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d70696173746f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'70696173746f77',_utf8mb4 X'5069617374c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'70696173746f77' AND slug=_utf8mb4 X'70696173746f77';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f'
                SET target.reference_key=_utf8mb4 X'7069617365637a6e6f',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'53494d433a30393231343338',
                target.reference_latitude=52.0814,target.reference_longitude=21.02397,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632343233',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'7069617365637a6e6f' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'746f776e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'7069617365637a6e6f',_utf8mb4 X'7069617365637a6e6f',_utf8mb4 X'5069617365637a6e6f',_utf8mb4 X'746f776e',parent.id,1270,1,_utf8mb4 X'53494d433a30393231343338',52.0814,21.02397,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632343233',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'7069617365637a6e6f',_utf8mb4 X'5069617365637a6e6f' FROM locations
        WHERE reference_key=_utf8mb4 X'7069617365637a6e6f' AND slug=_utf8mb4 X'7069617365637a6e6f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706f776961742d736f636861637a6577736b69',_utf8mb4 X'706f776961742d736f636861637a6577736b69',_utf8mb4 X'506f7769617420736f636861637a6577736b69',_utf8mb4 X'636f756e7479',parent.id,1280,0,_utf8mb4 X'544552433a31343238',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'6d617a6f776965636b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d7465726573696e',_utf8mb4 X'676d696e612d7465726573696e',_utf8mb4 X'476d696e61205465726573696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,1290,0,_utf8mb4 X'544552433a31343238303832',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d736f636861637a6577736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'706170726f746e6961',_utf8mb4 X'706170726f746e6961',_utf8mb4 X'506170726f746e6961',_utf8mb4 X'76696c6c616765',parent.id,1300,0,_utf8mb4 X'53494d433a30373338393431',52.20513,20.4232,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632363634',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7465726573696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'706170726f746e6961',_utf8mb4 X'506170726f746e6961' FROM locations
        WHERE reference_key=_utf8mb4 X'706170726f746e6961' AND slug=_utf8mb4 X'706170726f746e6961';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6f7a61726f772d6d617a6f776965636b69',_utf8mb4 X'676d696e612d6f7a61726f772d6d617a6f776965636b69',_utf8mb4 X'476d696e61204fc5bc6172c3b377204d617a6f776965636b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1310,0,_utf8mb4 X'544552433a31343332303633',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f7a61726f772d6d617a6f776965636b69',_utf8mb4 X'6f7a61726f772d6d617a6f776965636b69',_utf8mb4 X'4fc5bc6172c3b377204d617a6f776965636b69',_utf8mb4 X'746f776e',parent.id,1320,0,_utf8mb4 X'53494d433a30393231343135',52.21039,20.79716,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632373639',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f7a61726f772d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f7a61726f77206d617a6f776965636b69',_utf8mb4 X'4fc5bc6172c3b377204d617a6f776965636b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6f7a61726f772d6d617a6f776965636b69' AND slug=_utf8mb4 X'6f7a61726f772d6d617a6f776965636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d627277696e6f77',_utf8mb4 X'676d696e612d627277696e6f77',_utf8mb4 X'476d696e6120427277696ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1330,0,_utf8mb4 X'544552433a31343231303333',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f77637a61726e6961',_utf8mb4 X'6f77637a61726e6961',_utf8mb4 X'4f77637a61726e6961',_utf8mb4 X'76696c6c616765',parent.id,1340,0,_utf8mb4 X'53494d433a30303030373338',52.11114,20.70468,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632373832',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d627277696e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f77637a61726e6961',_utf8mb4 X'4f77637a61726e6961' FROM locations
        WHERE reference_key=_utf8mb4 X'6f77637a61726e6961' AND slug=_utf8mb4 X'6f77637a61726e6961';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6f74776f636b',_utf8mb4 X'676d696e612d6f74776f636b',_utf8mb4 X'476d696e61204f74776f636b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1350,0,_utf8mb4 X'544552433a31343137303231',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f74776f636b',_utf8mb4 X'6f74776f636b',_utf8mb4 X'4f74776f636b',_utf8mb4 X'746f776e',parent.id,1360,1,_utf8mb4 X'53494d433a30393231323337',52.10577,21.26129,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632373838',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f74776f636b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f74776f636b',_utf8mb4 X'4f74776f636b' FROM locations
        WHERE reference_key=_utf8mb4 X'6f74776f636b' AND slug=_utf8mb4 X'6f74776f636b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f74726562757379',_utf8mb4 X'6f74726562757379',_utf8mb4 X'4f7472c49962757379',_utf8mb4 X'76696c6c616765',parent.id,1370,0,_utf8mb4 X'53494d433a30303030373135',52.12843,20.76073,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373632373932',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d627277696e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f74726562757379',_utf8mb4 X'4f7472c49962757379' FROM locations
        WHERE reference_key=_utf8mb4 X'6f74726562757379' AND slug=_utf8mb4 X'6f74726562757379';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6f736965636b',_utf8mb4 X'676d696e612d6f736965636b',_utf8mb4 X'476d696e61204f736965636b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1380,0,_utf8mb4 X'544552433a31343137303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f736965636b',_utf8mb4 X'6f736965636b',_utf8mb4 X'4f736965636b',_utf8mb4 X'76696c6c616765',parent.id,1390,0,_utf8mb4 X'53494d433a30363833313932',51.96653,21.41913,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633303134',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f736965636b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f736965636b',_utf8mb4 X'4f736965636b' FROM locations
        WHERE reference_key=_utf8mb4 X'6f736965636b' AND slug=_utf8mb4 X'6f736965636b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f6c7461727a6577',_utf8mb4 X'6f6c7461727a6577',_utf8mb4 X'4fc5827461727a6577',_utf8mb4 X'76696c6c616765',parent.id,1400,0,_utf8mb4 X'53494d433a30303035393630',52.21192,20.75918,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633313531',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f7a61726f772d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f6c7461727a6577',_utf8mb4 X'4fc5827461727a6577' FROM locations
        WHERE reference_key=_utf8mb4 X'6f6c7461727a6577' AND slug=_utf8mb4 X'6f6c7461727a6577';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6e6f77792d64776f722d6d617a6f776965636b69',_utf8mb4 X'676d696e612d6e6f77792d64776f722d6d617a6f776965636b69',_utf8mb4 X'476d696e61204e6f7779204477c3b372204d617a6f776965636b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1410,0,_utf8mb4 X'544552433a31343134303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6e6f776f64776f72736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6f77792d64776f722d6d617a6f776965636b69',_utf8mb4 X'6e6f77792d64776f722d6d617a6f776965636b69',_utf8mb4 X'4e6f7779204477c3b372204d617a6f776965636b69',_utf8mb4 X'746f776e',parent.id,1420,0,_utf8mb4 X'53494d433a30393231313438',52.43022,20.71652,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633353536',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e6f77792d64776f722d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6f77792064776f72206d617a6f776965636b69',_utf8mb4 X'4e6f7779204477c3b372204d617a6f776965636b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6f77792d64776f722d6d617a6f776965636b69' AND slug=_utf8mb4 X'6e6f77792d64776f722d6d617a6f776965636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6c65737a6e6f776f6c61',_utf8mb4 X'676d696e612d6c65737a6e6f776f6c61',_utf8mb4 X'476d696e61204c65737a6e6f776f6c61',_utf8mb4 X'6d756e69636970616c697479',parent.id,1430,0,_utf8mb4 X'544552433a31343138303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6f77612d776f6c61',_utf8mb4 X'6e6f77612d776f6c61',_utf8mb4 X'4e6f776120576f6c61',_utf8mb4 X'76696c6c616765',parent.id,1440,0,_utf8mb4 X'53494d433a30303034393732',52.0928,20.97196,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633363838',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c65737a6e6f776f6c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6f776120776f6c61',_utf8mb4 X'4e6f776120576f6c61' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6f77612d776f6c61' AND slug=_utf8mb4 X'6e6f77612d776f6c61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6965706f726574',_utf8mb4 X'6e6965706f726574',_utf8mb4 X'4e6965706f72c49974',_utf8mb4 X'76696c6c616765',parent.id,1450,0,_utf8mb4 X'53494d433a30303035363538',52.43152,21.03212,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373633393031',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e6965706f726574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6965706f726574',_utf8mb4 X'4e6965706f72c49974' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6965706f726574' AND slug=_utf8mb4 X'6e6965706f726574';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6e617369656c736b',_utf8mb4 X'676d696e612d6e617369656c736b',_utf8mb4 X'476d696e61204e617369656c736b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1460,0,_utf8mb4 X'544552433a31343134303433',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6e6f776f64776f72736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e617369656c736b',_utf8mb4 X'6e617369656c736b',_utf8mb4 X'4e617369656c736b',_utf8mb4 X'746f776e',parent.id,1470,0,_utf8mb4 X'53494d433a30393330373430',52.58887,20.80553,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634313030',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e617369656c736b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e617369656c736b',_utf8mb4 X'4e617369656c736b' FROM locations
        WHERE reference_key=_utf8mb4 X'6e617369656c736b' AND slug=_utf8mb4 X'6e617369656c736b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6e617275737a65776f',_utf8mb4 X'676d696e612d6e617275737a65776f',_utf8mb4 X'476d696e61204e617275737a65776f',_utf8mb4 X'6d756e69636970616c697479',parent.id,1480,0,_utf8mb4 X'544552433a31343230303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d706c6f6e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e617275737a65776f',_utf8mb4 X'6e617275737a65776f',_utf8mb4 X'4e617275737a65776f',_utf8mb4 X'76696c6c616765',parent.id,1490,0,_utf8mb4 X'53494d433a30313139353035',52.52687,20.35157,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634313037',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e617275737a65776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e617275737a65776f',_utf8mb4 X'4e617275737a65776f' FROM locations
        WHERE reference_key=_utf8mb4 X'6e617275737a65776f' AND slug=_utf8mb4 X'6e617275737a65776f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6e616461727a796e',_utf8mb4 X'676d696e612d6e616461727a796e',_utf8mb4 X'476d696e61204e616461727a796e',_utf8mb4 X'6d756e69636970616c697479',parent.id,1500,0,_utf8mb4 X'544552433a31343231303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d707275737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e616461727a796e',_utf8mb4 X'6e616461727a796e',_utf8mb4 X'4e616461727a796e',_utf8mb4 X'76696c6c616765',parent.id,1510,0,_utf8mb4 X'53494d433a30303035333734',52.09438,20.80776,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634313934',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e616461727a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e616461727a796e',_utf8mb4 X'4e616461727a796e' FROM locations
        WHERE reference_key=_utf8mb4 X'6e616461727a796e' AND slug=_utf8mb4 X'6e616461727a796e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d79736961646c6f',_utf8mb4 X'6d79736961646c6f',_utf8mb4 X'4d7973696164c5826f',_utf8mb4 X'76696c6c616765',parent.id,1520,0,_utf8mb4 X'53494d433a30303034393433',52.10216,21.01856,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634323236',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c65737a6e6f776f6c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d79736961646c6f',_utf8mb4 X'4d7973696164c5826f' FROM locations
        WHERE reference_key=_utf8mb4 X'6d79736961646c6f' AND slug=_utf8mb4 X'6d79736961646c6f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d737a637a6f6e6f77',_utf8mb4 X'676d696e612d6d737a637a6f6e6f77',_utf8mb4 X'476d696e61204d737a637a6f6ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1530,0,_utf8mb4 X'544552433a31343338303233',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7a79726172646f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d737a637a6f6e6f77',_utf8mb4 X'6d737a637a6f6e6f77',_utf8mb4 X'4d737a637a6f6ec3b377',_utf8mb4 X'746f776e',parent.id,1540,0,_utf8mb4 X'53494d433a30393737303534',51.97415,20.52083,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634323639',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d737a637a6f6e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d737a637a6f6e6f77',_utf8mb4 X'4d737a637a6f6ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6d737a637a6f6e6f77' AND slug=_utf8mb4 X'6d737a637a6f6e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d726f7a79',_utf8mb4 X'676d696e612d6d726f7a79',_utf8mb4 X'476d696e61204d726f7a79',_utf8mb4 X'6d756e69636970616c697479',parent.id,1550,0,_utf8mb4 X'544552433a31343132313233',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d726f7a79',_utf8mb4 X'6d726f7a79',_utf8mb4 X'4d726f7a79',_utf8mb4 X'746f776e',parent.id,1560,0,_utf8mb4 X'53494d433a30363832393430',52.01975,20.36702,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634323933',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d726f7a79';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d726f7a79',_utf8mb4 X'4d726f7a79' FROM locations
        WHERE reference_key=_utf8mb4 X'6d726f7a79' AND slug=_utf8mb4 X'6d726f7a79';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b69',_utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b69',_utf8mb4 X'476d696e61204d69c584736b204d617a6f776965636b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1570,0,_utf8mb4 X'544552433a31343132303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d696e736b2d6d617a6f776965636b69',_utf8mb4 X'6d696e736b2d6d617a6f776965636b69',_utf8mb4 X'4d69c584736b204d617a6f776965636b69',_utf8mb4 X'746f776e',parent.id,1580,0,_utf8mb4 X'53494d433a30393735363837',52.17935,21.57251,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634363739',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d696e736b206d617a6f776965636b69',_utf8mb4 X'4d69c584736b204d617a6f776965636b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6d696e736b2d6d617a6f776965636b69' AND slug=_utf8mb4 X'6d696e736b2d6d617a6f776965636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d696c616e6f77656b',_utf8mb4 X'676d696e612d6d696c616e6f77656b',_utf8mb4 X'476d696e61204d696c616ec3b377656b',_utf8mb4 X'6d756e69636970616c697479',parent.id,1590,0,_utf8mb4 X'544552433a31343035303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f647a69736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d696c616e6f77656b',_utf8mb4 X'6d696c616e6f77656b',_utf8mb4 X'4d696c616ec3b377656b',_utf8mb4 X'746f776e',parent.id,1600,0,_utf8mb4 X'53494d433a30393231303230',52.11879,20.67155,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634373439',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696c616e6f77656b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d696c616e6f77656b',_utf8mb4 X'4d696c616ec3b377656b' FROM locations
        WHERE reference_key=_utf8mb4 X'6d696c616e6f77656b' AND slug=_utf8mb4 X'6d696c616e6f77656b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d6965746e65',_utf8mb4 X'6d6965746e65',_utf8mb4 X'4d69c499746e65',_utf8mb4 X'76696c6c616765',parent.id,1610,0,_utf8mb4 X'53494d433a30363731303230',51.92135,21.57457,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634373931',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676172776f6c696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d6965746e65',_utf8mb4 X'4d69c499746e65' FROM locations
        WHERE reference_key=_utf8mb4 X'6d6965746e65' AND slug=_utf8mb4 X'6d6965746e65';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d6965646e696577696365',_utf8mb4 X'6d6965646e696577696365',_utf8mb4 X'4d6965646e696577696365',_utf8mb4 X'76696c6c616765',parent.id,1620,0,_utf8mb4 X'53494d433a30373339343130',52.08293,20.30222,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634383933',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769736b69746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d6965646e696577696365',_utf8mb4 X'4d6965646e696577696365' FROM locations
        WHERE reference_key=_utf8mb4 X'6d6965646e696577696365' AND slug=_utf8mb4 X'6d6965646e696577696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d696368616c6f772d726567696e6f77',_utf8mb4 X'6d696368616c6f772d726567696e6f77',_utf8mb4 X'4d69636861c582c3b3772d526567696ec3b377',_utf8mb4 X'76696c6c616765',parent.id,1630,0,_utf8mb4 X'53494d433a30303035363431',52.41711,20.96595,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373634393536',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769656c69737a6577';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d696368616c6f7720726567696e6f77',_utf8mb4 X'4d69636861c582c3b3772d526567696ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6d696368616c6f772d726567696e6f77' AND slug=_utf8mb4 X'6d696368616c6f772d726567696e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d61726b69',_utf8mb4 X'676d696e612d6d61726b69',_utf8mb4 X'476d696e61204d61726b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1640,0,_utf8mb4 X'544552433a31343334303231',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d61726b69',_utf8mb4 X'6d61726b69',_utf8mb4 X'4d61726b69',_utf8mb4 X'746f776e',parent.id,1650,1,_utf8mb4 X'53494d433a30393230393031',52.32065,21.10474,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373635313931',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d61726b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d61726b69',_utf8mb4 X'4d61726b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6d61726b69' AND slug=_utf8mb4 X'6d61726b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d637a6f736e6f77',_utf8mb4 X'676d696e612d637a6f736e6f77',_utf8mb4 X'476d696e6120437a6f736ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1660,0,_utf8mb4 X'544552433a31343134303232',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6e6f776f64776f72736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c6f6d6e61',_utf8mb4 X'6c6f6d6e61',_utf8mb4 X'c5816f6d6e61',_utf8mb4 X'76696c6c616765',parent.id,1670,0,_utf8mb4 X'53494d433a30303031333437',52.38236,20.77858,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636303337',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d637a6f736e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c6f6d6e61',_utf8mb4 X'c5816f6d6e61' FROM locations
        WHERE reference_key=_utf8mb4 X'6c6f6d6e61' AND slug=_utf8mb4 X'6c6f6d6e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6c6f6d69616e6b69',_utf8mb4 X'676d696e612d6c6f6d69616e6b69',_utf8mb4 X'476d696e6120c5816f6d69616e6b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1680,0,_utf8mb4 X'544552433a31343332303533',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c6f6d69616e6b69',_utf8mb4 X'6c6f6d69616e6b69',_utf8mb4 X'c5816f6d69616e6b69',_utf8mb4 X'746f776e',parent.id,1690,0,_utf8mb4 X'53494d433a30393230383634',52.33413,20.88602,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636303432',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c6f6d69616e6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c6f6d69616e6b69',_utf8mb4 X'c5816f6d69616e6b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6c6f6d69616e6b69' AND slug=_utf8mb4 X'6c6f6d69616e6b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6f77652d6c6970696e79',_utf8mb4 X'6e6f77652d6c6970696e79',_utf8mb4 X'4e6f7765204c6970696e79',_utf8mb4 X'76696c6c616765',parent.id,1700,0,_utf8mb4 X'53494d433a30303130323836',52.35789,21.27125,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636323337',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d776f6c6f6d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6f7765206c6970696e79',_utf8mb4 X'4e6f7765204c6970696e79' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6f77652d6c6970696e79' AND slug=_utf8mb4 X'6e6f77652d6c6970696e79';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c65737a6e6f776f6c61',_utf8mb4 X'6c65737a6e6f776f6c61',_utf8mb4 X'4c65737a6e6f776f6c61',_utf8mb4 X'76696c6c616765',parent.id,1710,0,_utf8mb4 X'53494d433a30303034383032',52.09095,20.93479,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636333639',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c65737a6e6f776f6c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c65737a6e6f776f6c61',_utf8mb4 X'4c65737a6e6f776f6c61' FROM locations
        WHERE reference_key=_utf8mb4 X'6c65737a6e6f776f6c61' AND slug=_utf8mb4 X'6c65737a6e6f776f6c61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6c65737a6e6f',_utf8mb4 X'676d696e612d6c65737a6e6f',_utf8mb4 X'476d696e61204c65737a6e6f',_utf8mb4 X'6d756e69636970616c697479',parent.id,1720,0,_utf8mb4 X'544552433a31343332303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c65737a6e6f',_utf8mb4 X'6c65737a6e6f',_utf8mb4 X'4c65737a6e6f',_utf8mb4 X'76696c6c616765',parent.id,1730,0,_utf8mb4 X'53494d433a30303034343532',52.25799,20.59121,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636333733',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c65737a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c65737a6e6f',_utf8mb4 X'4c65737a6e6f' FROM locations
        WHERE reference_key=_utf8mb4 X'6c65737a6e6f' AND slug=_utf8mb4 X'6c65737a6e6f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6c6567696f6e6f776f',_utf8mb4 X'676d696e612d6c6567696f6e6f776f',_utf8mb4 X'476d696e61204c6567696f6e6f776f',_utf8mb4 X'6d756e69636970616c697479',parent.id,1740,0,_utf8mb4 X'544552433a31343038303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69';

UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key=_utf8mb4 X'676d696e612d6c6567696f6e6f776f'
                SET target.reference_key=_utf8mb4 X'6c6567696f6e6f776f',target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id=_utf8mb4 X'53494d433a30393230383036',
                target.reference_latitude=52.40149,target.reference_longitude=20.92664,target.source=_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636353535',target.aliases=_utf8mb4 X'5b5d',target.popular=1
                WHERE target.slug=_utf8mb4 X'6c6567696f6e6f776f' AND target.reference_key IS NULL AND target.kind=_utf8mb4 X'746f776e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c6567696f6e6f776f',_utf8mb4 X'6c6567696f6e6f776f',_utf8mb4 X'4c6567696f6e6f776f',_utf8mb4 X'746f776e',parent.id,1750,1,_utf8mb4 X'53494d433a30393230383036',52.40149,20.92664,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636353535',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c6567696f6e6f776f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c6567696f6e6f776f',_utf8mb4 X'4c6567696f6e6f776f' FROM locations
        WHERE reference_key=_utf8mb4 X'6c6567696f6e6f776f' AND slug=_utf8mb4 X'6c6567696f6e6f776f';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6c616a736b69',_utf8mb4 X'6c616a736b69',_utf8mb4 X'c581616a736b69',_utf8mb4 X'76696c6c616765',parent.id,1760,0,_utf8mb4 X'53494d433a30303038353333',52.42873,20.94946,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373636383238',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769656c69737a6577';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6c616a736b69',_utf8mb4 X'c581616a736b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6c616a736b69' AND slug=_utf8mb4 X'6c616a736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d67726f647a69736b2d6d617a6f776965636b69',_utf8mb4 X'676d696e612d67726f647a69736b2d6d617a6f776965636b69',_utf8mb4 X'476d696e612047726f647a69736b204d617a6f776965636b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1770,0,_utf8mb4 X'544552433a31343035303433',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f647a69736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b7369617a656e696365',_utf8mb4 X'6b7369617a656e696365',_utf8mb4 X'4b7369c485c5bc656e696365',_utf8mb4 X'76696c6c616765',parent.id,1780,0,_utf8mb4 X'53494d433a30303032333132',52.07766,20.69661,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373637313636',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d67726f647a69736b2d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b7369617a656e696365',_utf8mb4 X'4b7369c485c5bc656e696365' FROM locations
        WHERE reference_key=_utf8mb4 X'6b7369617a656e696365' AND slug=_utf8mb4 X'6b7369617a656e696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b692d31343132313132',_utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b692d31343132313132',_utf8mb4 X'476d696e61204d69c584736b204d617a6f776965636b69',_utf8mb4 X'6d756e69636970616c697479',parent.id,1790,0,_utf8mb4 X'544552433a31343132313132',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b726f6c6577696563',_utf8mb4 X'6b726f6c6577696563',_utf8mb4 X'4b72c3b36c6577696563',_utf8mb4 X'76696c6c616765',parent.id,1800,0,_utf8mb4 X'53494d433a30363831373936',52.20487,21.55663,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373637353134',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696e736b2d6d617a6f776965636b692d31343132313132';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b726f6c6577696563',_utf8mb4 X'4b72c3b36c6577696563' FROM locations
        WHERE reference_key=_utf8mb4 X'6b726f6c6577696563' AND slug=_utf8mb4 X'6b726f6c6577696563';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b6f6e7374616e63696e2d6a657a696f726e61',_utf8mb4 X'676d696e612d6b6f6e7374616e63696e2d6a657a696f726e61',_utf8mb4 X'476d696e61204b6f6e7374616e63696e2d4a657a696f726e61',_utf8mb4 X'6d756e69636970616c697479',parent.id,1810,0,_utf8mb4 X'544552433a31343138303233',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6f6e7374616e63696e2d6a657a696f726e61',_utf8mb4 X'6b6f6e7374616e63696e2d6a657a696f726e61',_utf8mb4 X'4b6f6e7374616e63696e2d4a657a696f726e61',_utf8mb4 X'746f776e',parent.id,1820,0,_utf8mb4 X'53494d433a30393230363334',52.0938,21.11761,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373638323136',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6f6e7374616e63696e2d6a657a696f726e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6f6e7374616e63696e206a657a696f726e61',_utf8mb4 X'4b6f6e7374616e63696e2d4a657a696f726e61' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6f6e7374616e63696e2d6a657a696f726e61' AND slug=_utf8mb4 X'6b6f6e7374616e63696e2d6a657a696f726e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6f7061637a2d6b6f6c6f6e6961',_utf8mb4 X'6f7061637a2d6b6f6c6f6e6961',_utf8mb4 X'4f7061637a2d4b6f6c6f6e6961',_utf8mb4 X'76696c6c616765',parent.id,1830,0,_utf8mb4 X'53494d433a30303035323536',52.1792,20.90097,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373638353336',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696368616c6f77696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6f7061637a206b6f6c6f6e6961',_utf8mb4 X'4f7061637a2d4b6f6c6f6e6961' FROM locations
        WHERE reference_key=_utf8mb4 X'6f7061637a2d6b6f6c6f6e6961' AND slug=_utf8mb4 X'6f7061637a2d6b6f6c6f6e6961';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b6f6c6269656c',_utf8mb4 X'676d696e612d6b6f6c6269656c',_utf8mb4 X'476d696e61204b6fc5826269656c',_utf8mb4 X'6d756e69636970616c697479',parent.id,1840,0,_utf8mb4 X'544552433a31343137303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6f6c6269656c',_utf8mb4 X'6b6f6c6269656c',_utf8mb4 X'4b6fc5826269656c',_utf8mb4 X'76696c6c616765',parent.id,1850,0,_utf8mb4 X'53494d433a30363734373637',52.06431,21.48153,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373638383037',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6f6c6269656c';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6f6c6269656c',_utf8mb4 X'4b6fc5826269656c' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6f6c6269656c' AND slug=_utf8mb4 X'6b6f6c6269656c';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b6f62796c6b61',_utf8mb4 X'676d696e612d6b6f62796c6b61',_utf8mb4 X'476d696e61204b6f6279c5826b61',_utf8mb4 X'6d756e69636970616c697479',parent.id,1860,0,_utf8mb4 X'544552433a31343334303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6f62796c6b61',_utf8mb4 X'6b6f62796c6b61',_utf8mb4 X'4b6f6279c5826b61',_utf8mb4 X'746f776e',parent.id,1870,0,_utf8mb4 X'53494d433a30393230353339',52.33953,21.19589,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373638393035',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6f62796c6b61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6f62796c6b61',_utf8mb4 X'4b6f6279c5826b61' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6f62796c6b61' AND slug=_utf8mb4 X'6b6f62796c6b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b6c656d626f77',_utf8mb4 X'676d696e612d6b6c656d626f77',_utf8mb4 X'476d696e61204b6c656d62c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,1880,0,_utf8mb4 X'544552433a31343334303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6c656d626f77',_utf8mb4 X'6b6c656d626f77',_utf8mb4 X'4b6c656d62c3b377',_utf8mb4 X'76696c6c616765',parent.id,1890,0,_utf8mb4 X'53494d433a30353131343835',52.4065,21.33176,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639313036',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6c656d626f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6c656d626f77',_utf8mb4 X'4b6c656d62c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6c656d626f77' AND slug=_utf8mb4 X'6b6c656d626f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b69656c70696e',_utf8mb4 X'6b69656c70696e',_utf8mb4 X'4b6965c58270696e',_utf8mb4 X'76696c6c616765',parent.id,1900,0,_utf8mb4 X'53494d433a30303035313434',52.35796,20.86214,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639323333',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c6f6d69616e6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b69656c70696e',_utf8mb4 X'4b6965c58270696e' FROM locations
        WHERE reference_key=_utf8mb4 X'6b69656c70696e' AND slug=_utf8mb4 X'6b69656c70696e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b6172637a6577',_utf8mb4 X'676d696e612d6b6172637a6577',_utf8mb4 X'476d696e61204b6172637a6577',_utf8mb4 X'6d756e69636970616c697479',parent.id,1910,0,_utf8mb4 X'544552433a31343137303433',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6172637a6577',_utf8mb4 X'6b6172637a6577',_utf8mb4 X'4b6172637a6577',_utf8mb4 X'746f776e',parent.id,1920,0,_utf8mb4 X'53494d433a30393230353030',52.07655,21.24962,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639353339',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6172637a6577';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6172637a6577',_utf8mb4 X'4b6172637a6577' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6172637a6577' AND slug=_utf8mb4 X'6b6172637a6577';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b616e6965',_utf8mb4 X'6b616e6965',_utf8mb4 X'4b616e6965',_utf8mb4 X'76696c6c616765',parent.id,1930,0,_utf8mb4 X'53494d433a30303030353732',52.13841,20.76901,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639353831',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d627277696e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b616e6965',_utf8mb4 X'4b616e6965' FROM locations
        WHERE reference_key=_utf8mb4 X'6b616e6965' AND slug=_utf8mb4 X'6b616e6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6b616d70696e6f73',_utf8mb4 X'676d696e612d6b616d70696e6f73',_utf8mb4 X'476d696e61204b616d70696e6f73',_utf8mb4 X'6d756e69636970616c697479',parent.id,1940,0,_utf8mb4 X'544552433a31343332303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b616d70696e6f73',_utf8mb4 X'6b616d70696e6f73',_utf8mb4 X'4b616d70696e6f73',_utf8mb4 X'76696c6c616765',parent.id,1950,0,_utf8mb4 X'53494d433a30303033313937',52.26837,20.46307,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373639363030',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b616d70696e6f73';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b616d70696e6f73',_utf8mb4 X'4b616d70696e6f73' FROM locations
        WHERE reference_key=_utf8mb4 X'6b616d70696e6f73' AND slug=_utf8mb4 X'6b616d70696e6f73';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a6f7a65666f736c6177',_utf8mb4 X'6a6f7a65666f736c6177',_utf8mb4 X'4ac3b37a65666f73c5826177',_utf8mb4 X'76696c6c616765',parent.id,1960,0,_utf8mb4 X'53494d433a30303036333632',52.1005,21.04629,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730303038',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a6f7a65666f736c6177',_utf8mb4 X'4ac3b37a65666f73c5826177' FROM locations
        WHERE reference_key=_utf8mb4 X'6a6f7a65666f736c6177' AND slug=_utf8mb4 X'6a6f7a65666f736c6177';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6a6f6e696563',_utf8mb4 X'676d696e612d6a6f6e696563',_utf8mb4 X'476d696e61204a6f6e696563',_utf8mb4 X'6d756e69636970616c697479',parent.id,1970,0,_utf8mb4 X'544552433a31343230303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d706c6f6e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a6f6e696563',_utf8mb4 X'6a6f6e696563',_utf8mb4 X'4a6f6e696563',_utf8mb4 X'76696c6c616765',parent.id,1980,0,_utf8mb4 X'53494d433a30313136353939',52.60128,20.58177,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730303238',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6a6f6e696563';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a6f6e696563',_utf8mb4 X'4a6f6e696563' FROM locations
        WHERE reference_key=_utf8mb4 X'6a6f6e696563' AND slug=_utf8mb4 X'6a6f6e696563';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a617a6761727a6577',_utf8mb4 X'6a617a6761727a6577',_utf8mb4 X'4a617a6761727a6577',_utf8mb4 X'76696c6c616765',parent.id,1990,0,_utf8mb4 X'53494d433a30303036333430',52.0394,20.99625,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730313933',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a617a6761727a6577',_utf8mb4 X'4a617a6761727a6577' FROM locations
        WHERE reference_key=_utf8mb4 X'6a617a6761727a6577' AND slug=_utf8mb4 X'6a617a6761727a6577';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a61776f726f7761',_utf8mb4 X'6a61776f726f7761',_utf8mb4 X'4a61776f726f7761',_utf8mb4 X'76696c6c616765',parent.id,2000,0,_utf8mb4 X'53494d433a30303037393832',52.1445,20.95762,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730323136',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261737a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a61776f726f7761',_utf8mb4 X'4a61776f726f7761' FROM locations
        WHERE reference_key=_utf8mb4 X'6a61776f726f7761' AND slug=_utf8mb4 X'6a61776f726f7761';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a617369656e696361',_utf8mb4 X'6a617369656e696361',_utf8mb4 X'4a617369656e696361',_utf8mb4 X'76696c6c616765',parent.id,2010,0,_utf8mb4 X'53494d433a30353231363039',52.41415,21.4115,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730333438',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d746c75737a637a';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a617369656e696361',_utf8mb4 X'4a617369656e696361' FROM locations
        WHERE reference_key=_utf8mb4 X'6a617369656e696361' AND slug=_utf8mb4 X'6a617369656e696361';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6a616b746f726f77',_utf8mb4 X'676d696e612d6a616b746f726f77',_utf8mb4 X'476d696e61204a616b746f72c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2020,0,_utf8mb4 X'544552433a31343035303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d67726f647a69736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a616b746f726f77',_utf8mb4 X'6a616b746f726f77',_utf8mb4 X'4a616b746f72c3b377',_utf8mb4 X'76696c6c616765',parent.id,2030,0,_utf8mb4 X'53494d433a30373238353233',52.07829,20.54546,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730363135',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6a616b746f726f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a616b746f726f77',_utf8mb4 X'4a616b746f72c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6a616b746f726f77' AND slug=_utf8mb4 X'6a616b746f726f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6a61646f77',_utf8mb4 X'676d696e612d6a61646f77',_utf8mb4 X'476d696e61204a6164c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2040,0,_utf8mb4 X'544552433a31343334303632',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776f6c6f6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a61646f77',_utf8mb4 X'6a61646f77',_utf8mb4 X'4a6164c3b377',_utf8mb4 X'76696c6c616765',parent.id,2050,0,_utf8mb4 X'53494d433a30363733323230',52.47849,21.63199,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730363632',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6a61646f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a61646f77',_utf8mb4 X'4a6164c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6a61646f77' AND slug=_utf8mb4 X'6a61646f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6a61626c6f6e6e61',_utf8mb4 X'676d696e612d6a61626c6f6e6e61',_utf8mb4 X'476d696e61204a6162c5826f6e6e61',_utf8mb4 X'6d756e69636970616c697479',parent.id,2060,0,_utf8mb4 X'544552433a31343038303232',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6c6567696f6e6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a61626c6f6e6e61',_utf8mb4 X'6a61626c6f6e6e61',_utf8mb4 X'4a6162c5826f6e6e61',_utf8mb4 X'76696c6c616765',parent.id,2070,0,_utf8mb4 X'53494d433a30303033303034',52.37885,20.91745,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373730373036',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6a61626c6f6e6e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a61626c6f6e6e61',_utf8mb4 X'4a6162c5826f6e6e61' FROM locations
        WHERE reference_key=_utf8mb4 X'6a61626c6f6e6e61' AND slug=_utf8mb4 X'6a61626c6f6e6e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'686f726e6f77656b',_utf8mb4 X'686f726e6f77656b',_utf8mb4 X'486f726ec3b377656b',_utf8mb4 X'76696c6c616765',parent.id,2080,0,_utf8mb4 X'53494d433a30303038373537',52.28638,20.80793,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731303031',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d697a6162656c696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'686f726e6f77656b',_utf8mb4 X'486f726ec3b377656b' FROM locations
        WHERE reference_key=_utf8mb4 X'686f726e6f77656b' AND slug=_utf8mb4 X'686f726e6f77656b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d68616c696e6f77',_utf8mb4 X'676d696e612d68616c696e6f77',_utf8mb4 X'476d696e612048616c696ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2090,0,_utf8mb4 X'544552433a31343132303733',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'68616c696e6f77',_utf8mb4 X'68616c696e6f77',_utf8mb4 X'48616c696ec3b377',_utf8mb4 X'746f776e',parent.id,2100,0,_utf8mb4 X'53494d433a30303032373636',52.2288,21.3551,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731313530',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d68616c696e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'68616c696e6f77',_utf8mb4 X'48616c696ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'68616c696e6f77' AND slug=_utf8mb4 X'68616c696e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'67757a6f77',_utf8mb4 X'67757a6f77',_utf8mb4 X'47757ac3b377',_utf8mb4 X'76696c6c616765',parent.id,2110,0,_utf8mb4 X'53494d433a30373339333038',52.11626,20.33672,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731313932',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7769736b69746b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'67757a6f77',_utf8mb4 X'47757ac3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'67757a6f77' AND slug=_utf8mb4 X'67757a6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'67726f647a69736b2d6d617a6f776965636b69',_utf8mb4 X'67726f647a69736b2d6d617a6f776965636b69',_utf8mb4 X'47726f647a69736b204d617a6f776965636b69',_utf8mb4 X'746f776e',parent.id,2120,1,_utf8mb4 X'53494d433a30393230333830',52.10387,20.6337,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731343031',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d67726f647a69736b2d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'67726f647a69736b206d617a6f776965636b69',_utf8mb4 X'47726f647a69736b204d617a6f776965636b69' FROM locations
        WHERE reference_key=_utf8mb4 X'67726f647a69736b2d6d617a6f776965636b69' AND slug=_utf8mb4 X'67726f647a69736b2d6d617a6f776965636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'73746172652d677261626965',_utf8mb4 X'73746172652d677261626965',_utf8mb4 X'537461726520477261626965',_utf8mb4 X'76696c6c616765',parent.id,2130,0,_utf8mb4 X'53494d433a30303130333030',52.36973,21.3188,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731363335',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d776f6c6f6d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'737461726520677261626965',_utf8mb4 X'537461726520477261626965' FROM locations
        WHERE reference_key=_utf8mb4 X'73746172652d677261626965' AND slug=_utf8mb4 X'73746172652d677261626965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d676f72612d6b616c7761726961',_utf8mb4 X'676d696e612d676f72612d6b616c7761726961',_utf8mb4 X'476d696e612047c3b37261204b616c7761726961',_utf8mb4 X'6d756e69636970616c697479',parent.id,2140,0,_utf8mb4 X'544552433a31343138303133',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7069617365637a796e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676f72612d6b616c7761726961',_utf8mb4 X'676f72612d6b616c7761726961',_utf8mb4 X'47c3b37261204b616c7761726961',_utf8mb4 X'746f776e',parent.id,2150,0,_utf8mb4 X'53494d433a30393230333231',51.97653,21.21537,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731383730',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676f72612d6b616c7761726961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'676f7261206b616c7761726961',_utf8mb4 X'47c3b37261204b616c7761726961' FROM locations
        WHERE reference_key=_utf8mb4 X'676f72612d6b616c7761726961' AND slug=_utf8mb4 X'676f72612d6b616c7761726961';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676f6c6b6f77',_utf8mb4 X'676f6c6b6f77',_utf8mb4 X'476fc5826bc3b377',_utf8mb4 X'76696c6c616765',parent.id,2160,0,_utf8mb4 X'53494d433a30303036323936',52.04172,20.97101,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373731393234',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7069617365637a6e6f';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'676f6c6b6f77',_utf8mb4 X'476fc5826bc3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'676f6c6b6f77' AND slug=_utf8mb4 X'676f6c6b6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d676172776f6c696e2d31343033303131',_utf8mb4 X'676d696e612d676172776f6c696e2d31343033303131',_utf8mb4 X'476d696e6120476172776f6c696e',_utf8mb4 X'6d756e69636970616c697479',parent.id,2170,0,_utf8mb4 X'544552433a31343033303131',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d676172776f6c696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676172776f6c696e',_utf8mb4 X'676172776f6c696e',_utf8mb4 X'476172776f6c696e',_utf8mb4 X'746f776e',parent.id,2180,0,_utf8mb4 X'53494d433a30393735323835',51.89747,21.61466,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373732333339',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676172776f6c696e2d31343033303131';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'676172776f6c696e',_utf8mb4 X'476172776f6c696e' FROM locations
        WHERE reference_key=_utf8mb4 X'676172776f6c696e' AND slug=_utf8mb4 X'676172776f6c696e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'647a69656b616e6f772d6c65736e79',_utf8mb4 X'647a69656b616e6f772d6c65736e79',_utf8mb4 X'447a69656b616ec3b377204c65c59b6e79',_utf8mb4 X'76696c6c616765',parent.id,2190,0,_utf8mb4 X'53494d433a30303035313135',52.35243,20.85124,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373732373232',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c6f6d69616e6b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'647a69656b616e6f77206c65736e79',_utf8mb4 X'447a69656b616ec3b377204c65c59b6e79' FROM locations
        WHERE reference_key=_utf8mb4 X'647a69656b616e6f772d6c65736e79' AND slug=_utf8mb4 X'647a69656b616e6f772d6c65736e79';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6475637a6b69',_utf8mb4 X'6475637a6b69',_utf8mb4 X'4475637a6b69',_utf8mb4 X'76696c6c616765',parent.id,2200,0,_utf8mb4 X'53494d433a30303130323035',52.36271,21.29047,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373732383733',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d776f6c6f6d696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6475637a6b69',_utf8mb4 X'4475637a6b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6475637a6b69' AND slug=_utf8mb4 X'6475637a6b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d646562652d7769656c6b6965',_utf8mb4 X'676d696e612d646562652d7769656c6b6965',_utf8mb4 X'476d696e612044c4996265205769656c6b6965',_utf8mb4 X'6d756e69636970616c697479',parent.id,2210,0,_utf8mb4 X'544552433a31343132303532',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6d696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'646562652d7769656c6b6965',_utf8mb4 X'646562652d7769656c6b6965',_utf8mb4 X'44c4996265205769656c6b6965',_utf8mb4 X'76696c6c616765',parent.id,2220,0,_utf8mb4 X'53494d433a30363730303534',52.19961,21.44334,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373733333836',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d646562652d7769656c6b6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'64656265207769656c6b6965',_utf8mb4 X'44c4996265205769656c6b6965' FROM locations
        WHERE reference_key=_utf8mb4 X'646562652d7769656c6b6965' AND slug=_utf8mb4 X'646562652d7769656c6b6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d637a657277696e736b2d6e61642d7769736c61',_utf8mb4 X'676d696e612d637a657277696e736b2d6e61642d7769736c61',_utf8mb4 X'476d696e6120437a65727769c584736b206e616420576973c582c485',_utf8mb4 X'6d756e69636970616c697479',parent.id,2230,0,_utf8mb4 X'544552433a31343230303432',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d706c6f6e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'637a657277696e736b2d6e61642d7769736c61',_utf8mb4 X'637a657277696e736b2d6e61642d7769736c61',_utf8mb4 X'437a65727769c584736b206e616420576973c582c485',_utf8mb4 X'76696c6c616765',parent.id,2240,0,_utf8mb4 X'53494d433a30353631383835',52.39828,20.3096,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373733373531',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d637a657277696e736b2d6e61642d7769736c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'637a657277696e736b206e6164207769736c61',_utf8mb4 X'437a65727769c584736b206e616420576973c582c485' FROM locations
        WHERE reference_key=_utf8mb4 X'637a657277696e736b2d6e61642d7769736c61' AND slug=_utf8mb4 X'637a657277696e736b2d6e61642d7769736c61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'637a6572736b',_utf8mb4 X'637a6572736b',_utf8mb4 X'437a6572736b',_utf8mb4 X'76696c6c616765',parent.id,2250,0,_utf8mb4 X'53494d433a30303031363935',51.95876,21.23108,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373733373539',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676f72612d6b616c7761726961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'637a6572736b',_utf8mb4 X'437a6572736b' FROM locations
        WHERE reference_key=_utf8mb4 X'637a6572736b' AND slug=_utf8mb4 X'637a6572736b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6368796e6f77',_utf8mb4 X'6368796e6f77',_utf8mb4 X'4368796ec3b377',_utf8mb4 X'76696c6c616765',parent.id,2260,0,_utf8mb4 X'53494d433a30363136343937',51.90425,21.08208,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373734323433',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6368796e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6368796e6f77',_utf8mb4 X'4368796ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'6368796e6f77' AND slug=_utf8mb4 X'6368796e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d63656c657374796e6f77',_utf8mb4 X'676d696e612d63656c657374796e6f77',_utf8mb4 X'476d696e612043656c657374796ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2270,0,_utf8mb4 X'544552433a31343137303332',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d6f74776f636b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'63656c657374796e6f77',_utf8mb4 X'63656c657374796e6f77',_utf8mb4 X'43656c657374796ec3b377',_utf8mb4 X'76696c6c616765',parent.id,2280,0,_utf8mb4 X'53494d433a30303030373830',52.06093,21.39107,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373734363431',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d63656c657374796e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'63656c657374796e6f77',_utf8mb4 X'43656c657374796ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'63656c657374796e6f77' AND slug=_utf8mb4 X'63656c657374796e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'627277696e6f77',_utf8mb4 X'627277696e6f77',_utf8mb4 X'427277696ec3b377',_utf8mb4 X'746f776e',parent.id,2290,0,_utf8mb4 X'53494d433a30393230323834',52.14269,20.71697,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373735323234',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d627277696e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'627277696e6f77',_utf8mb4 X'427277696ec3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'627277696e6f77' AND slug=_utf8mb4 X'627277696e6f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d62726f63686f77',_utf8mb4 X'676d696e612d62726f63686f77',_utf8mb4 X'476d696e612042726f6368c3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2300,0,_utf8mb4 X'544552433a31343238303232',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d736f636861637a6577736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'62726f63686f77',_utf8mb4 X'62726f63686f77',_utf8mb4 X'42726f6368c3b377',_utf8mb4 X'76696c6c616765',parent.id,2310,0,_utf8mb4 X'53494d433a30303039353830',52.3195,20.26257,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373735333334',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d62726f63686f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'62726f63686f77',_utf8mb4 X'42726f6368c3b377' FROM locations
        WHERE reference_key=_utf8mb4 X'62726f63686f77' AND slug=_utf8mb4 X'62726f63686f77';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d6272616e737a637a796b',_utf8mb4 X'676d696e612d6272616e737a637a796b',_utf8mb4 X'476d696e6120427261c584737a637a796b',_utf8mb4 X'6d756e69636970616c697479',parent.id,2320,0,_utf8mb4 X'544552433a31343335303132',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d7779737a6b6f77736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6272616e737a637a796b',_utf8mb4 X'6272616e737a637a796b',_utf8mb4 X'427261c584737a637a796b',_utf8mb4 X'76696c6c616765',parent.id,2330,0,_utf8mb4 X'53494d433a30353036353039',52.62931,21.58745,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373735333538',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6272616e737a637a796b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6272616e737a637a796b',_utf8mb4 X'427261c584737a637a796b' FROM locations
        WHERE reference_key=_utf8mb4 X'6272616e737a637a796b' AND slug=_utf8mb4 X'6272616e737a637a796b';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d626c6f6e6965',_utf8mb4 X'676d696e612d626c6f6e6965',_utf8mb4 X'476d696e612042c5826f6e6965',_utf8mb4 X'6d756e69636970616c697479',parent.id,2340,0,_utf8mb4 X'544552433a31343332303133',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d776172737a6177736b692d7a6163686f646e69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'626c6f6e6965',_utf8mb4 X'626c6f6e6965',_utf8mb4 X'42c5826f6e6965',_utf8mb4 X'746f776e',parent.id,2350,0,_utf8mb4 X'53494d433a30393230323439',52.19849,20.61709,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373735383230',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d626c6f6e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'626c6f6e6965',_utf8mb4 X'42c5826f6e6965' FROM locations
        WHERE reference_key=_utf8mb4 X'626c6f6e6965' AND slug=_utf8mb4 X'626c6f6e6965';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6269656e696577696365',_utf8mb4 X'6269656e696577696365',_utf8mb4 X'4269656e696577696365',_utf8mb4 X'76696c6c616765',parent.id,2360,0,_utf8mb4 X'53494d433a30303030303436',52.18268,20.56306,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373735393736',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d626c6f6e6965';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6269656e696577696365',_utf8mb4 X'4269656e696577696365' FROM locations
        WHERE reference_key=_utf8mb4 X'6269656e696577696365' AND slug=_utf8mb4 X'6269656e696577696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6269656c617761',_utf8mb4 X'6269656c617761',_utf8mb4 X'4269656c617761',_utf8mb4 X'76696c6c616765',parent.id,2370,0,_utf8mb4 X'53494d433a30303033363635',52.10888,21.13152,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736303233',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6b6f6e7374616e63696e2d6a657a696f726e61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6269656c617761',_utf8mb4 X'4269656c617761' FROM locations
        WHERE reference_key=_utf8mb4 X'6269656c617761' AND slug=_utf8mb4 X'6269656c617761';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'62616e696f636861',_utf8mb4 X'62616e696f636861',_utf8mb4 X'42616e696f636861',_utf8mb4 X'76696c6c616765',parent.id,2380,0,_utf8mb4 X'53494d433a30303031353139',52.01653,21.13984,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736343430',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d676f72612d6b616c7761726961';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'62616e696f636861',_utf8mb4 X'42616e696f636861' FROM locations
        WHERE reference_key=_utf8mb4 X'62616e696f636861' AND slug=_utf8mb4 X'62616e696f636861';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6175677573746f776b61',_utf8mb4 X'6175677573746f776b61',_utf8mb4 X'417567757374c3b3776b61',_utf8mb4 X'76696c6c616765',parent.id,2390,0,_utf8mb4 X'53494d433a30363833313035',51.98598,21.49608,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a373736353935',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f736965636b';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6175677573746f776b61',_utf8mb4 X'417567757374c3b3776b61' FROM locations
        WHERE reference_key=_utf8mb4 X'6175677573746f776b61' AND slug=_utf8mb4 X'6175677573746f776b61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6164616d6f77697a6e61',_utf8mb4 X'6164616d6f77697a6e61',_utf8mb4 X'4164616d6f77697a6e61',_utf8mb4 X'76696c6c616765',parent.id,2400,0,_utf8mb4 X'53494d433a30303032313131',52.07624,20.62254,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36363935353934',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d67726f647a69736b2d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6164616d6f77697a6e61',_utf8mb4 X'4164616d6f77697a6e61' FROM locations
        WHERE reference_key=_utf8mb4 X'6164616d6f77697a6e61' AND slug=_utf8mb4 X'6164616d6f77697a6e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'647563686e696365',_utf8mb4 X'647563686e696365',_utf8mb4 X'447563686e696365',_utf8mb4 X'76696c6c616765',parent.id,2410,0,_utf8mb4 X'53494d433a30303035373736',52.20161,20.79901,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a36393537393232',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6f7a61726f772d6d617a6f776965636b69';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'647563686e696365',_utf8mb4 X'447563686e696365' FROM locations
        WHERE reference_key=_utf8mb4 X'647563686e696365' AND slug=_utf8mb4 X'647563686e696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6f77612d697769637a6e61',_utf8mb4 X'6e6f77612d697769637a6e61',_utf8mb4 X'4e6f776120497769637a6e61',_utf8mb4 X'76696c6c616765',parent.id,2420,0,_utf8mb4 X'53494d433a30303034393636',52.09158,21.00414,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a37353232353137',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6c65737a6e6f776f6c61';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6f776120697769637a6e61',_utf8mb4 X'4e6f776120497769637a6e61' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6f77612d697769637a6e61' AND slug=_utf8mb4 X'6e6f77612d697769637a6e61';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d736f636861637a6577',_utf8mb4 X'676d696e612d736f636861637a6577',_utf8mb4 X'476d696e6120536f636861637a6577',_utf8mb4 X'6d756e69636970616c697479',parent.id,2430,0,_utf8mb4 X'544552433a31343238303732',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d736f636861637a6577736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'637a6572776f6e6b612d70617263656c',_utf8mb4 X'637a6572776f6e6b612d70617263656c',_utf8mb4 X'437a6572776f6e6b612d50617263656c',_utf8mb4 X'76696c6c616765',parent.id,2440,0,_utf8mb4 X'53494d433a30373338313833',52.21586,20.26481,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a37353335353239',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d736f636861637a6577';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'637a6572776f6e6b612070617263656c',_utf8mb4 X'437a6572776f6e6b612d50617263656c' FROM locations
        WHERE reference_key=_utf8mb4 X'637a6572776f6e6b612d70617263656c' AND slug=_utf8mb4 X'637a6572776f6e6b612d70617263656c';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'697a6162656c696e',_utf8mb4 X'697a6162656c696e',_utf8mb4 X'497a6162656c696e',_utf8mb4 X'76696c6c616765',parent.id,2450,0,_utf8mb4 X'53494d433a30303035353938',52.29992,20.81729,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a37353335353832',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6e6965706f726574';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'697a6162656c696e',_utf8mb4 X'497a6162656c696e' FROM locations
        WHERE reference_key=_utf8mb4 X'697a6162656c696e' AND slug=_utf8mb4 X'697a6162656c696e';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6e6f77652d67726f63686f6c696365',_utf8mb4 X'6e6f77652d67726f63686f6c696365',_utf8mb4 X'4e6f77652047726f63686f6c696365',_utf8mb4 X'76696c6c616765',parent.id,2460,0,_utf8mb4 X'53494d433a30303038303230',52.15924,20.9111,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a37353736363637',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261737a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6e6f77652067726f63686f6c696365',_utf8mb4 X'4e6f77652047726f63686f6c696365' FROM locations
        WHERE reference_key=_utf8mb4 X'6e6f77652d67726f63686f6c696365' AND slug=_utf8mb4 X'6e6f77652d67726f63686f6c696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'676d696e612d74726f6a616e6f77',_utf8mb4 X'676d696e612d74726f6a616e6f77',_utf8mb4 X'476d696e612054726f6a616ec3b377',_utf8mb4 X'6d756e69636970616c697479',parent.id,2470,0,_utf8mb4 X'544552433a31343033313232',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'706f776961742d676172776f6c696e736b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'626162696365',_utf8mb4 X'626162696365',_utf8mb4 X'426162696365',_utf8mb4 X'76696c6c616765',parent.id,2480,0,_utf8mb4 X'53494d433a30363932333334',52.25037,20.85051,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a38363034383338',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d74726f6a616e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'626162696365',_utf8mb4 X'426162696365' FROM locations
        WHERE reference_key=_utf8mb4 X'626162696365' AND slug=_utf8mb4 X'626162696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'697a6162656c696e2d63',_utf8mb4 X'697a6162656c696e2d63',_utf8mb4 X'497a6162656c696e2043',_utf8mb4 X'76696c6c616765',parent.id,2490,0,_utf8mb4 X'53494d433a30303038373836',52.29929,20.80381,_utf8mb4 X'544552595420323031382d303320c2b72047656f4e616d65733a3131363934353531',_utf8mb4 X'5b22497a6162656c696e225d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d697a6162656c696e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'697a6162656c696e2063',_utf8mb4 X'497a6162656c696e2043' FROM locations
        WHERE reference_key=_utf8mb4 X'697a6162656c696e2d63' AND slug=_utf8mb4 X'697a6162656c696e2d63';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'697a6162656c696e',_utf8mb4 X'497a6162656c696e' FROM locations
        WHERE reference_key=_utf8mb4 X'697a6162656c696e2d63' AND slug=_utf8mb4 X'697a6162656c696e2d63';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6a616e6b69',_utf8mb4 X'6a616e6b69',_utf8mb4 X'4a616e6b69',_utf8mb4 X'76696c6c616765',parent.id,2500,0,_utf8mb4 X'53494d433a30303037393736',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d7261737a796e';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6a616e6b69',_utf8mb4 X'4a616e6b69' FROM locations
        WHERE reference_key=_utf8mb4 X'6a616e6b69' AND slug=_utf8mb4 X'6a616e6b69';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6d696368616c6f77696365',_utf8mb4 X'6d696368616c6f77696365',_utf8mb4 X'4d69636861c5826f77696365',_utf8mb4 X'76696c6c616765',parent.id,2510,0,_utf8mb4 X'53494d433a30303035323130',NULL,NULL,_utf8mb4 X'544552595420323031382d3033',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'676d696e612d6d696368616c6f77696365';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6d696368616c6f77696365',_utf8mb4 X'4d69636861c5826f77696365' FROM locations
        WHERE reference_key=_utf8mb4 X'6d696368616c6f77696365' AND slug=_utf8mb4 X'6d696368616c6f77696365';

INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT _utf8mb4 X'6b6162617479',_utf8mb4 X'6b6162617479',_utf8mb4 X'4b6162617479',_utf8mb4 X'61726561',parent.id,2520,0,NULL,52.13012,21.08148,_utf8mb4 X'47656f4e616d65733a373639383933',_utf8mb4 X'5b5d' FROM locations AS parent WHERE parent.reference_key=_utf8mb4 X'757273796e6f77';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT 'location',id,_utf8mb4 X'6b6162617479',_utf8mb4 X'4b6162617479' FROM locations
        WHERE reference_key=_utf8mb4 X'6b6162617479' AND slug=_utf8mb4 X'6b6162617479';

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'73616d6f63686f64',_utf8mb4 X'5b2273616d6f63686f64222c226175746f222c22706f6a617a64225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6175746f',_utf8mb4 X'5b2273616d6f63686f64222c226175746f222c22706f6a617a64225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'70727a6570726f7761647a6b61',_utf8mb4 X'5b2270727a6570726f7761647a222c2270727a656e6f73696e79225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'70727a6570726f7761647a6b69',_utf8mb4 X'5b2270727a6570726f7761647a222c2270727a656e6f73696e79225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'656c656b7472796b',_utf8mb4 X'5b22656c656b7472222c22656c656b7472796b225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'75736c75676920656c656b747279637a6e65',_utf8mb4 X'5b22656c656b7472222c22656c656b7472796b225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6b6c696d6174797a61636a61',_utf8mb4 X'5b226b6c696d6174797a222c226b6c696d61225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6b6c696d61',_utf8mb4 X'5b226b6c696d6174797a222c226b6c696d61225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6d6f6e74617a206b6c696d6174797a61636a69',_utf8mb4 X'5b226b6c696d6174797a222c226b6c696d61225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'77796e616a656d206d6965737a6b616e6961',_utf8mb4 X'5b2277796e616a656d206d6965737a6b616e6961222c2277796e616a656d206d6965737a6b616e222c226d6965737a6b616e696520646f2077796e616a65636961225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6d6965737a6b616e696520646f2077796e616a65636961',_utf8mb4 X'5b2277796e616a656d206d6965737a6b616e6961222c2277796e616a656d206d6965737a6b616e222c226d6965737a6b616e696520646f2077796e616a65636961225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6c617a69656e6b61',_utf8mb4 X'5b226c617a69656e225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6879647261756c696b',_utf8mb4 X'5b226879647261756c222c22776f646e6f6b616e616c697a225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6e617072617779',_utf8mb4 X'5b226e6170726177222c22736572776973225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6c6f646f776b61',_utf8mb4 X'5b226c6f646f77222c2263686c6f647a225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'776b72657461726b61',_utf8mb4 X'5b22776b72657461726b222c22776965727461726b225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6d65626c65',_utf8mb4 X'5b226d65626c225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6d616c6f77616e6965',_utf8mb4 X'5b226d616c6f77616e222c226d616c6172225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'64657074616b',_utf8mb4 X'5b22737061636572222c2264657074616b225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'7063',_utf8mb4 X'5b226b6f6d7075746572222c226c6170746f70225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'616764',_utf8mb4 X'5b22616764225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'77207761',_utf8mb4 X'5b22776172737a617761225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'75736c7567692072656d6f6e746f7765',_utf8mb4 X'5b2272656d6f6e74222c2277796b6f6e637a656e225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'72656d6e6f74',_utf8mb4 X'5b2272656d6f6e74225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'70727a6570726f77647a6b61',_utf8mb4 X'5b2270727a6570726f7761647a225d');

INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            (_utf8mb4 X'6b696c6d6174797a61636a61',_utf8mb4 X'5b226b6c696d6174797a225d');

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
            VALUES ('editorial',1,_utf8mb4 X'6d6965737a6b616e6961206e612077796e616a656d',_utf8mb4 X'4d6965737a6b616e6961206e612077796e616a656d');

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
            VALUES ('editorial',2,_utf8mb4 X'656c656b7472796379207720776172737a61776965',_utf8mb4 X'456c656b7472796379207720576172737a61776965');

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
            VALUES ('editorial',3,_utf8mb4 X'73616d6f63686f6479206f736f626f7765',_utf8mb4 X'53616d6f63686f6479206f736f626f7765');

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
            VALUES ('editorial',4,_utf8mb4 X'7370727a6174616e6965206d6965737a6b616e',_utf8mb4 X'5370727ac48574616e6965206d6965737a6b61c584');
