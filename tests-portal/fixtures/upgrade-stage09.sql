INSERT INTO service_requests (public_id,owner_id,creation_key,state,title,search_text,draft_data,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T97',id,'64962eb9-ee72-4440-8efa-afc0bd11c8c0','draft','Zachowane zlecenie Etapu 09','','{}',UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM users WHERE email='legacy-client@example.test';
INSERT INTO request_offers (public_id,request_id,company_id,authority_id,actor_id,state,draft_data,amount_grosze,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T98',r.id,c.id,c.owner_id,c.owner_id,'draft','{}',790000,UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM service_requests r CROSS JOIN company_sites c WHERE r.public_id='01JC3S7X0N6XBPACWDT14R6T97' AND c.nip='9918002307';
INSERT INTO lead_grants (grant_key,company_id,authority_id,actor_id,kind,source,total,available,starts_at,expires_at)
SELECT '96b985ce-3342-418f-854b-bf1cefdeec9c',id,owner_id,owner_id,'answer','administration',21,19,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 30 DAY FROM company_sites WHERE nip='9918002307';
INSERT INTO lead_ledger (company_id,grant_id,actor_id,entry_key,kind,units,created_at)
SELECT company_id,id,actor_id,'upgrade-stage09-credit','grant',21,UTC_TIMESTAMP() FROM lead_grants;
