INSERT INTO company_sites (public_id,owner_id,nip,registry,slug,name,state,draft_data,public_data,search_text,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T61',id,'9918002307','{}','firma-z-etapu-08','Zachowana firma Etapu 08','published','{}','{}','',UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM users WHERE email='legacy@example.test';
INSERT INTO users (public_id,name,email,password,email_verified_at)
VALUES ('01JC3S7X0N6XBPACWDT14R6T62','Pracownik Etapu 08','legacy-employee@example.test','testowy-hash',UTC_TIMESTAMP());
INSERT INTO company_members (company_id,user_id,role,capabilities,joined_at)
SELECT c.id,u.id,'employee','["listings"]',UTC_TIMESTAMP() FROM company_sites c JOIN users u ON u.email='legacy-employee@example.test';
INSERT INTO company_entries (public_id,company_id,kind,title,draft_data,public_data,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T63',id,'project','Zachowane portfolio','{}','{}',UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM company_sites
UNION ALL SELECT '01JC3S7X0N6XBPACWDT14R6T65',id,'service','Zachowana usługa','{}','{}',UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM company_sites;
INSERT INTO company_grants (company_id,tier,actor_id,reason,starts_at,ends_at)
SELECT id,'pro',owner_id,'Zachowany przydział Etapu 08',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 30 DAY FROM company_sites;
INSERT INTO company_reviews (public_id,company_id,user_id,rating,body,scores,basis,state,fingerprint,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T64',c.id,u.id,5,'Zachowana opinia Etapu 08','{}','confirmed_service','published',REPEAT('s',64),UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM company_sites c JOIN users u ON u.email='legacy-client@example.test';
INSERT INTO message_threads (public_id,company_site_id,company_service_id,company_service_key,initiator_id,owner_id,listing_title,created_at,activity_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T66',c.id,e.id,e.id,u.id,c.owner_id,'Zapytanie o usługę z Etapu 08',UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM company_sites c JOIN company_entries e ON e.company_id=c.id AND e.kind='service' JOIN users u ON u.email='legacy-client@example.test';
