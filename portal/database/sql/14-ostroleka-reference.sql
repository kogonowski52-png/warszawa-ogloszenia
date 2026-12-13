INSERT IGNORE INTO locations (reference_key, slug, name, kind, sort_order, registry_id, source)
    VALUES ('mazowieckie', 'mazowieckie', 'Mazowieckie', 'region', 10, 'TERC:14', 'GUS TERYT 2018');

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'powiat-miasto-ostroleka', 'powiat-miasto-ostroleka', 'Ostrołęka · miasto na prawach powiatu', 'county', id, 10, 'TERC:1461', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='mazowieckie';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'powiat-ostrolecki', 'powiat-ostrolecki', 'Powiat ostrołęcki', 'county', id, 20, 'TERC:1415', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='mazowieckie';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'gmina-miasto-ostroleka', 'gmina-miasto-ostroleka', 'Ostrołęka · gmina miejska', 'municipality', id, 10, 'TERC:1461011', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='powiat-miasto-ostroleka';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'gmina-rzekun', 'gmina-rzekun', 'Gmina Rzekuń', 'municipality', id, 10, 'TERC:1415102', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='powiat-ostrolecki';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'gmina-lelis', 'gmina-lelis', 'Gmina Lelis', 'municipality', id, 20, 'TERC:1415062', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='powiat-ostrolecki';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, registry_id, source)
    SELECT 'gmina-olszewo-borki', 'gmina-olszewo-borki', 'Gmina Olszewo-Borki', 'municipality', id, 30, 'TERC:1415092', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='powiat-ostrolecki';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, popular, registry_id, reference_latitude, reference_longitude, source, aliases)
    SELECT 'ostroleka', 'ostroleka', 'Ostrołęka', 'city', id, 10, 1, 'SIMC:0966079', 53.08621, 21.57566, 'GUS TERYT 2018 / GeoNames:762909', JSON_ARRAY('Ostroleka')
    FROM locations WHERE reference_key='gmina-miasto-ostroleka';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, popular, registry_id, reference_latitude, reference_longitude, source)
    SELECT 'rzekun', 'rzekun', 'Rzekuń', 'village', id, 20, 1, 'SIMC:0519558', 53.04756, 21.62069, 'GUS TERYT 2018 / GeoNames:759757'
    FROM locations WHERE reference_key='gmina-rzekun';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, popular, registry_id, reference_latitude, reference_longitude, source)
    SELECT 'lelis', 'lelis', 'Lelis', 'village', id, 30, 1, 'SIMC:0513018', 53.18166, 21.55844, 'GUS TERYT 2018 / GeoNames:766509'
    FROM locations WHERE reference_key='gmina-lelis';

INSERT IGNORE INTO locations (reference_key, slug, name, kind, parent_id, sort_order, popular, registry_id, source)
    SELECT 'olszewo-borki', 'olszewo-borki', 'Olszewo-Borki', 'village', id, 40, 1, 'SIMC:0515968', 'GUS TERYT 2018'
    FROM locations WHERE reference_key='gmina-olszewo-borki';

INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
    VALUES ('editorial',2,'elektrycy w ostrołęce','Elektrycy w Ostrołęce');
