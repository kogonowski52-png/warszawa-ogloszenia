INSERT INTO finance_tax_rates (code,basis_points,effective_at) VALUES ('23',2300,'2026-01-01');
SET @tax = LAST_INSERT_ID();
SET @product = (SELECT id FROM finance_products WHERE sku='lead-answers-10');
INSERT INTO finance_prices (product_id,tax_id,gross,starts_at) VALUES (@product,@tax,1230,'2026-01-01');
SET @price = LAST_INSERT_ID();
SET @site = (SELECT id FROM company_sites WHERE nip='9918002307');
SET @owner = (SELECT owner_id FROM company_sites WHERE id=@site);

INSERT INTO finance_orders (public_id,number,user_id,company_id,authority_id,checkout_key,checkout_hash,mode,status,delivery_status,
    net,tax,gross,discount,refunded,buyer_cipher,seller_cipher,terms,created_at,expires_at,paid_at,fulfilled_at)
VALUES ('01KG0M10000000000000000001','UPG-ETAP-10',@owner,@site,@owner,UUID(),REPEAT('b',64),'AUTOMATED_TEST',
    'partially_refunded','done',1000,230,1230,0,123,'snapshot-nabywcy','snapshot-sprzedawcy','{}',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 1 HOUR,UTC_TIMESTAMP(),UTC_TIMESTAMP());
SET @order = LAST_INSERT_ID();
INSERT INTO finance_items (order_id,product_id,price_id,tax_id,sku,name,product_version,quantity,unit_gross,discount,tax_code,tax_basis_points,net,tax,gross,delivery)
VALUES (@order,@product,@price,@tax,'lead-answers-10','Kredyty Etapu 10',1,1,1230,0,'23',2300,1000,230,1230,'{"delivery_type":"leads","kind":"answer","days":90,"units":10}');
SET @item = LAST_INSERT_ID();
INSERT INTO finance_payments (reference,order_id,provider,merchant,mode,remote_id,state,gross,currency,created_at,captured_at)
VALUES ('01KG0M10000000000000000002',@order,'test','automated-test','AUTOMATED_TEST','LEGACY-10','captured',1230,'PLN',UTC_TIMESTAMP(),UTC_TIMESTAMP());
SET @payment = LAST_INSERT_ID();
UPDATE finance_orders SET captured_payment_id=@payment WHERE id=@order;
INSERT INTO finance_refunds (public_id,order_id,payment_id,request_key,request_by,reason_cipher,gross,state,two_person,remote_id,created_at,confirmed_at,total_after)
VALUES ('01KG0M10000000000000000003',@order,@payment,UUID(),@owner,'snapshot-zwrotu',123,'confirmed',0,'REFUND-LEGACY',UTC_TIMESTAMP(),UTC_TIMESTAMP(),123);
SET @refund = LAST_INSERT_ID();
INSERT INTO finance_documents (public_id,order_id,payment_id,kind,number,issue_key,snapshot_cipher,net,tax,gross,issued_on)
VALUES ('01KG0M10000000000000000004',@order,@payment,'invoice','TEST-FV-10','legacy-invoice-10','stara-faktura',1000,230,1230,UTC_DATE());
SET @invoice = LAST_INSERT_ID();
INSERT INTO finance_documents (public_id,order_id,payment_id,refund_id,original_id,kind,number,issue_key,snapshot_cipher,net,tax,gross,issued_on)
VALUES ('01KG0M10000000000000000005',@order,@payment,@refund,@invoice,'correction','TEST-KOR-10','legacy-correction-10','stara-korekta',-100,-23,-123,UTC_DATE());
INSERT INTO finance_audit (order_id,event,entity_id,details,created_at) VALUES (@order,'refund.confirmed',@refund,'{"gross":123}',UTC_TIMESTAMP());
INSERT INTO lead_grants (grant_key,company_id,authority_id,actor_id,kind,source,total,available,starts_at,expires_at,finance_item_id)
VALUES (UUID(),@site,@owner,@owner,'answer','purchase',10,7,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 90 DAY,@item);
