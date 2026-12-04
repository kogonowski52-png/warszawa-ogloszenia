CREATE TABLE finance_settings (
    id tinyint unsigned PRIMARY KEY,
    options json NOT NULL,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_sellers (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    effective_at datetime(6) NOT NULL UNIQUE,
    profile_cipher text NOT NULL,
    created_by bigint unsigned NOT NULL,
    approved_by bigint unsigned NULL,
    approved_at datetime(6) NULL,
    INDEX finance_seller_effective (effective_at DESC,approved_at),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_tax_rates (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    code varchar(16) CHARACTER SET ascii NOT NULL,
    basis_points smallint unsigned NOT NULL,
    exemption varchar(250) NULL,
    effective_at datetime(6) NOT NULL,
    UNIQUE KEY finance_tax_version (code,effective_at),
    CHECK (basis_points <= 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_products (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    sku varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name varchar(120) NOT NULL,
    description varchar(500) NOT NULL,
    kind varchar(32) CHARACTER SET ascii NOT NULL,
    state enum('draft','active','inactive') NOT NULL DEFAULT 'draft',
    version int unsigned NOT NULL DEFAULT 1,
    delivery json NOT NULL,
    period_days smallint unsigned NULL,
    INDEX finance_catalog (state,id),
    CHECK (period_days IS NULL OR period_days BETWEEN 1 AND 730)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_prices (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    product_id bigint unsigned NOT NULL,
    tax_id bigint unsigned NOT NULL,
    category_id bigint unsigned NULL,
    account_type varchar(16) CHARACTER SET ascii NULL,
    company_tier varchar(16) CHARACTER SET ascii NULL,
    gross int unsigned NOT NULL,
    starts_at datetime(6) NOT NULL,
    ends_at datetime(6) NULL,
    INDEX finance_price_lookup (product_id,starts_at DESC,id DESC),
    FOREIGN KEY (product_id) REFERENCES finance_products(id) ON DELETE RESTRICT,
    FOREIGN KEY (tax_id) REFERENCES finance_tax_rates(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CHECK (gross BETWEEN 1 AND 10000000),
    CHECK (ends_at IS NULL OR ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_buyers (
    user_id bigint unsigned PRIMARY KEY,
    profile_cipher text NOT NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_coupons (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    code varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    kind enum('percent','fixed','free') NOT NULL,
    value int unsigned NOT NULL,
    scope json NOT NULL,
    starts_at datetime(6) NOT NULL,
    ends_at datetime(6) NOT NULL,
    max_uses int unsigned NOT NULL,
    per_user smallint unsigned NOT NULL,
    min_gross int unsigned NOT NULL DEFAULT 0,
    max_discount int unsigned NULL,
    stackable boolean NOT NULL DEFAULT FALSE,
    active boolean NOT NULL DEFAULT TRUE,
    CHECK (max_uses > 0 AND per_user > 0 AND ends_at > starts_at),
    CHECK (kind <> 'percent' OR value BETWEEN 1 AND 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_orders (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    number varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    user_id bigint unsigned NOT NULL,
    company_id bigint unsigned NULL,
    authority_id bigint unsigned NULL,
    checkout_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    checkout_hash char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    status enum('pending','verifying','paid','fulfilling','fulfilled','cancelled','expired','partially_refunded','refunded','review') NOT NULL DEFAULT 'pending',
    delivery_status enum('waiting','queued','done','review') NOT NULL DEFAULT 'waiting',
    captured_payment_id bigint unsigned NULL UNIQUE,
    net int unsigned NOT NULL,
    tax int unsigned NOT NULL,
    gross int unsigned NOT NULL,
    discount int unsigned NOT NULL,
    refunded int unsigned NOT NULL DEFAULT 0,
    reserved_refund int unsigned NOT NULL DEFAULT 0,
    currency char(3) CHARACTER SET ascii NOT NULL DEFAULT 'PLN',
    buyer_cipher text NOT NULL,
    seller_cipher text NOT NULL,
    terms json NOT NULL,
    created_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    paid_at datetime(6) NULL,
    fulfilled_at datetime(6) NULL,
    UNIQUE KEY finance_checkout (user_id,checkout_key),
    INDEX finance_orders_user (user_id,mode,id DESC),
    INDEX finance_orders_company (company_id,authority_id,mode,id DESC),
    INDEX finance_orders_expiry (status,expires_at,id),
    INDEX finance_orders_report (mode,created_at,status,paid_at,id),
    INDEX finance_orders_paid (mode,paid_at,id,gross,net,tax),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (gross = net + tax AND refunded + reserved_refund <= gross),
    CHECK (currency = 'PLN'),
    CHECK ((company_id IS NULL) = (authority_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_items (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    order_id bigint unsigned NOT NULL,
    product_id bigint unsigned NOT NULL,
    price_id bigint unsigned NOT NULL,
    listing_id bigint unsigned NULL,
    tax_id bigint unsigned NOT NULL,
    sku varchar(40) CHARACTER SET ascii NOT NULL,
    name varchar(120) NOT NULL,
    product_version int unsigned NOT NULL,
    quantity smallint unsigned NOT NULL,
    unit_gross int unsigned NOT NULL,
    discount int unsigned NOT NULL,
    tax_code varchar(16) CHARACTER SET ascii NOT NULL,
    tax_basis_points smallint unsigned NOT NULL,
    tax_exemption varchar(250) NULL,
    net int unsigned NOT NULL,
    tax int unsigned NOT NULL,
    gross int unsigned NOT NULL,
    delivery json NOT NULL,
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (product_id) REFERENCES finance_products(id) ON DELETE RESTRICT,
    FOREIGN KEY (price_id) REFERENCES finance_prices(id) ON DELETE RESTRICT,
    INDEX finance_item_listing (listing_id,order_id),
    INDEX finance_item_report (order_id,sku,tax_code,tax_basis_points,quantity,gross,net,tax),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (tax_id) REFERENCES finance_tax_rates(id) ON DELETE RESTRICT,
    CHECK (quantity BETWEEN 1 AND 10 AND gross = net + tax AND unit_gross * quantity = gross + discount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_coupon_uses (
    coupon_id bigint unsigned NOT NULL,
    order_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    status enum('reserved','used','released') NOT NULL,
    PRIMARY KEY (coupon_id,order_id),
    INDEX finance_coupon_user (coupon_id,user_id,status),
    FOREIGN KEY (coupon_id) REFERENCES finance_coupons(id) ON DELETE RESTRICT,
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_payments (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    reference char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    order_id bigint unsigned NOT NULL UNIQUE,
    provider enum('p24','payu','test') NOT NULL,
    merchant varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    remote_id varchar(80) CHARACTER SET ascii COLLATE ascii_bin NULL,
    redirect_cipher text NULL,
    state enum('registering','open','verifying','captured','cancelled','unknown','review') NOT NULL,
    gross int unsigned NOT NULL,
    currency char(3) CHARACTER SET ascii NOT NULL,
    created_at datetime(6) NOT NULL,
    captured_at datetime(6) NULL,
    UNIQUE KEY finance_remote (provider,merchant,mode,remote_id),
    INDEX finance_payments_report (mode,captured_at,id),
    INDEX finance_payments_watch (mode,state,created_at,id),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    CHECK (gross > 0 AND currency = 'PLN')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE finance_orders ADD FOREIGN KEY (captured_payment_id) REFERENCES finance_payments(id) ON DELETE RESTRICT;

CREATE TABLE finance_payment_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    payment_id bigint unsigned NOT NULL,
    fingerprint char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    remote_id varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state varchar(24) CHARACTER SET ascii NOT NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY finance_notice (payment_id,fingerprint),
    FOREIGN KEY (payment_id) REFERENCES finance_payments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_refunds (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    order_id bigint unsigned NOT NULL,
    payment_id bigint unsigned NOT NULL,
    request_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_by bigint unsigned NOT NULL,
    approve_by bigint unsigned NULL,
    reason_cipher text NOT NULL,
    gross int unsigned NOT NULL,
    remote_id varchar(80) CHARACTER SET ascii COLLATE ascii_bin NULL,
    state enum('requested','approved','sending','pending','confirmed','rejected','review') NOT NULL,
    two_person boolean NOT NULL,
    created_at datetime(6) NOT NULL,
    confirmed_at datetime(6) NULL,
    total_after int unsigned NULL,
    UNIQUE KEY finance_refund_request (order_id,request_key),
    UNIQUE KEY finance_refund_remote (payment_id,remote_id),
    INDEX finance_refund_report (confirmed_at,payment_id,gross),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (payment_id) REFERENCES finance_payments(id) ON DELETE RESTRICT,
    FOREIGN KEY (request_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (approve_by) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (gross > 0),
    CHECK (NOT two_person OR approve_by IS NULL OR approve_by <> request_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_claims (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    order_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NOT NULL,
    kind enum('complaint','withdrawal','chargeback') NOT NULL,
    state enum('open','review','resolved','rejected') NOT NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX finance_claim_queue (state,id DESC),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_claim_messages (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    claim_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NOT NULL,
    body_cipher text NOT NULL,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (claim_id) REFERENCES finance_claims(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_sequences (
    series varchar(22) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    last_number int unsigned NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_documents (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    order_id bigint unsigned NOT NULL,
    payment_id bigint unsigned NULL,
    refund_id bigint unsigned NULL UNIQUE,
    original_id bigint unsigned NULL,
    kind enum('invoice','correction','proforma','order','receipt') NOT NULL,
    number varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    issue_key varchar(72) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    snapshot_cipher mediumtext NOT NULL,
    net int NOT NULL,
    tax int NOT NULL,
    gross int NOT NULL,
    issued_on date NOT NULL,
    sold_on date NULL,
    ksef_required boolean NOT NULL DEFAULT FALSE,
    INDEX finance_documents_order (order_id,id DESC),
    INDEX finance_documents_report (issued_on,id),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (payment_id) REFERENCES finance_payments(id) ON DELETE RESTRICT,
    FOREIGN KEY (refund_id) REFERENCES finance_refunds(id) ON DELETE RESTRICT,
    FOREIGN KEY (original_id) REFERENCES finance_documents(id) ON DELETE RESTRICT,
    CHECK (net + tax = gross)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_ksef_jobs (
    document_id bigint unsigned PRIMARY KEY,
    environment enum('test','production') NOT NULL,
    state enum('queued','opening','sending','closing','checking','upo','accepted','rejected','review') NOT NULL,
    session_ref varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    invoice_ref varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ksef_number varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    xml_cipher mediumtext NULL,
    upo_cipher mediumtext NULL,
    crypto_cipher text NULL,
    auth_cipher text NULL,
    xml_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    last_code smallint unsigned NULL,
    updated_at datetime(6) NOT NULL,
    INDEX finance_ksef_status (state,updated_at,document_id),
    FOREIGN KEY (document_id) REFERENCES finance_documents(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_work (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    kind enum('register','verify','fulfil','refund_send','refund_poll','documents','ksef','notify','reconcile') NOT NULL,
    entity_id bigint unsigned NOT NULL,
    status enum('queued','running','done','review') NOT NULL DEFAULT 'queued',
    run_at datetime(6) NOT NULL,
    lease_key char(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    lease_until datetime(6) NULL,
    generation int unsigned NOT NULL DEFAULT 0,
    attempts smallint unsigned NOT NULL DEFAULT 0,
    last_code varchar(40) CHARACTER SET ascii NULL,
    UNIQUE KEY finance_work_once (kind,entity_id),
    INDEX finance_work_queue (status,run_at,id),
    INDEX finance_work_leases (status,lease_until,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_audit (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    order_id bigint unsigned NULL,
    actor_id bigint unsigned NULL,
    event varchar(48) CHARACTER SET ascii NOT NULL,
    entity_id bigint unsigned NULL,
    details json NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX finance_audit_order (order_id,id DESC),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_issues (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    issue_key varchar(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    order_id bigint unsigned NULL,
    kind varchar(36) CHARACTER SET ascii NOT NULL,
    state enum('open','resolved') NOT NULL DEFAULT 'open',
    details json NOT NULL,
    resolved_by bigint unsigned NULL,
    created_at datetime(6) NOT NULL,
    resolved_at datetime(6) NULL,
    INDEX finance_issue_queue (state,id DESC),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE finance_settlements (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    provider enum('p24','payu','test') NOT NULL,
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    merchant varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    entry_ref varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    remote_id varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    payment_id bigint unsigned NULL,
    kind enum('payment','refund','chargeback') NOT NULL,
    gross int unsigned NOT NULL,
    fee int unsigned NOT NULL,
    net int NOT NULL,
    settled_on date NOT NULL,
    imported_by bigint unsigned NOT NULL,
    UNIQUE KEY finance_statement_entry (provider,mode,merchant,entry_ref),
    INDEX finance_statement_report (mode,settled_on,id,fee,net),
    FOREIGN KEY (payment_id) REFERENCES finance_payments(id) ON DELETE RESTRICT,
    FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (net = CASE WHEN kind = 'payment' THEN CAST(gross AS SIGNED) - CAST(fee AS SIGNED) ELSE -CAST(gross AS SIGNED) - CAST(fee AS SIGNED) END)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listing_publication_grants ADD finance_item_id bigint unsigned NULL UNIQUE,
    ADD revoked_at datetime(6) NULL, ADD FOREIGN KEY (finance_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT;
ALTER TABLE company_grants ADD finance_item_id bigint unsigned NULL UNIQUE,
    ADD FOREIGN KEY (finance_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT;
ALTER TABLE lead_grants MODIFY source enum('administration','free','purchase') NOT NULL,
    ADD finance_item_id bigint unsigned NULL UNIQUE,
    ADD FOREIGN KEY (finance_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT;
