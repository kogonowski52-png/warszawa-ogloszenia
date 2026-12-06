INSERT INTO ad_advertisers (owner_id,scope_key,public_name,payer_name,terms_version,terms_at)
SELECT id,CONCAT('U:',id),'Reklamodawca historyczny','Reklamodawca historyczny','test',UTC_TIMESTAMP()
FROM users WHERE email='legacy@example.test';

INSERT INTO ad_campaigns (public_id,advertiser_id,created_by,name,model,sale_mode,state,devices,targeting,schedule,starts_at,ends_at,used_units,spent_milli_grosze,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T61',id,owner_id,'Kampania zachowana','cpm','rotation','ended','["desktop"]','{}','{}',
       '2026-12-01 10:00:00','2026-12-01 14:00:00',1,315,UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM ad_advertisers;

INSERT INTO ad_creatives (public_id,advertiser_id,format,device,state,destination,title,cta,alt,created_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T62',id,'native','all','approved','https://example.test/','Kreacja historyczna','Sprawdź','Kreacja',UTC_TIMESTAMP()
FROM ad_advertisers;

INSERT INTO ad_campaign_creatives (campaign_id,creative_id)
SELECT c.id,m.id FROM ad_campaigns c JOIN ad_creatives m ON m.advertiser_id=c.advertiser_id;

INSERT INTO ad_campaign_slots (campaign_id,placement_id)
SELECT c.id,p.id FROM ad_campaigns c CROSS JOIN ad_placements p WHERE p.code='home-local';

INSERT INTO ad_bookings (campaign_id,order_id,state,sale_mode,hold_until,starts_at,ends_at,created_at)
SELECT c.id,o.id,'confirmed','rotation','2026-12-01 10:00:00',c.starts_at,c.ends_at,c.created_at
FROM ad_campaigns c CROSS JOIN finance_orders o WHERE o.number='UPG-ETAP-10';

INSERT INTO ad_booking_slots (booking_id,placement_id)
SELECT b.id,s.placement_id FROM ad_bookings b JOIN ad_campaign_slots s ON s.campaign_id=b.campaign_id;

INSERT INTO ad_events (token_id,campaign_id,creative_id,placement_id,device,day,kind,cost_milli_grosze,units,created_at,processed)
SELECT '01JC3S7X0N6XBPACWDT14R6T63',c.id,m.creative_id,s.placement_id,'desktop','2026-12-01','visible',315,1,UTC_TIMESTAMP(),true
FROM ad_campaigns c JOIN ad_campaign_slots s ON s.campaign_id=c.id JOIN ad_campaign_creatives m ON m.campaign_id=c.id;

INSERT INTO ad_daily (generation,campaign_id,day,placement_id,creative_id,category_id,location_id,device,visible,units,cost_milli_grosze)
SELECT 1,campaign_id,day,placement_id,creative_id,0,0,device,1,units,cost_milli_grosze FROM ad_events;

INSERT INTO ad_audit (action,campaign_id,actor_id,context,created_at)
SELECT 'fixture.payment',id,created_by,'{}',UTC_TIMESTAMP() FROM ad_campaigns;
