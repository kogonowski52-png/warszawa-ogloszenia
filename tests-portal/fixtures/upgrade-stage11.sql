UPDATE mon_settings SET options=JSON_SET(options,'$.trial_days',21) WHERE id=1;
INSERT INTO mon_finance_state (mode,first_day,next_day,updated_at)
VALUES ('AUTOMATED_TEST','2026-12-01','2026-12-02','2026-12-02 00:00:00');
INSERT INTO mon_finance_days (mode,day,orders,failed,paid,gross,net,tax,refunds,payments,refund_count,settled_count,settled_fees,settled_net,updated_at)
VALUES ('AUTOMATED_TEST','2026-12-01',1,0,1,1230,1000,230,123,1,1,0,0,0,'2026-12-02 00:00:00');
