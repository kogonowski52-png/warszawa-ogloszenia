CREATE TABLE ad_settings (
    id tinyint unsigned PRIMARY KEY,
    enabled boolean NOT NULL DEFAULT false,
    sales_enabled boolean NOT NULL DEFAULT false,
    hold_minutes tinyint unsigned NOT NULL DEFAULT 15,
    terms_version varchar(24) NOT NULL,
    content_policy varchar(1600) NOT NULL DEFAULT 'Odrzucaj oszustwa, phishing, podszywanie się, nielegalne produkty oraz wprowadzające w błąd deklaracje. W razie wątpliwości poproś o dokumenty lub poprawkę.',
    CHECK (id = 1 AND hold_minutes BETWEEN 5 AND 45)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_formats (
    code varchar(24) CHARACTER SET ascii PRIMARY KEY,
    label varchar(60) NOT NULL,
    width smallint unsigned NULL,
    height smallint unsigned NULL,
    max_bytes int unsigned NOT NULL,
    enabled boolean NOT NULL DEFAULT true
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_placements (
    id smallint unsigned AUTO_INCREMENT PRIMARY KEY,
    code varchar(40) CHARACTER SET ascii NOT NULL UNIQUE,
    label varchar(100) NOT NULL,
    surface varchar(40) CHARACTER SET ascii NOT NULL,
    formats json NOT NULL,
    devices json NOT NULL,
    capacity tinyint unsigned NOT NULL,
    enabled boolean NOT NULL DEFAULT true,
    bookable boolean NOT NULL DEFAULT true,
    fallback_enabled boolean NOT NULL DEFAULT true,
    CHECK (capacity BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_blackouts (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    placement_id smallint unsigned NOT NULL,
    starts_at datetime NOT NULL,
    ends_at datetime NOT NULL,
    reason varchar(250) NOT NULL,
    INDEX ad_blackout_calendar (placement_id, ends_at, starts_at),
    FOREIGN KEY (placement_id) REFERENCES ad_placements(id),
    CHECK (starts_at < ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_advertisers (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    owner_id bigint unsigned NOT NULL,
    company_id bigint unsigned NULL UNIQUE,
    scope_key varchar(24) CHARACTER SET ascii NOT NULL UNIQUE,
    public_name varchar(120) NOT NULL,
    payer_name varchar(120) NOT NULL,
    terms_version varchar(24) NOT NULL,
    terms_at datetime NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_campaigns (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    advertiser_id bigint unsigned NOT NULL,
    created_by bigint unsigned NOT NULL,
    name varchar(120) NOT NULL,
    goal varchar(180) NULL,
    model enum('time','pack','cpm','house') NOT NULL,
    sale_mode enum('rotation','exclusive') NOT NULL,
    state enum('draft','submitted','changes','approved','rejected','paused','ended','blocked') NOT NULL DEFAULT 'draft',
    devices json NOT NULL,
    targeting json NOT NULL,
    schedule json NOT NULL,
    starts_at datetime NOT NULL,
    ends_at datetime NOT NULL,
    units int unsigned NULL,
    daily_units int unsigned NULL,
    budget_grosze int unsigned NULL,
    cpm_grosze int unsigned NULL,
    used_units int unsigned NOT NULL DEFAULT 0,
    spent_milli_grosze bigint unsigned NOT NULL DEFAULT 0,
    daily_key date NULL,
    daily_used int unsigned NOT NULL DEFAULT 0,
    approved_identity json NULL,
    weight tinyint unsigned NOT NULL DEFAULT 1,
    revision int unsigned NOT NULL DEFAULT 1,
    wizard_step tinyint unsigned NOT NULL DEFAULT 1,
    started_notice_at datetime NULL,
    ending_notice_at datetime NULL,
    finished_notice_at datetime NULL,
    updated_at datetime NOT NULL,
    created_at datetime NOT NULL,
    INDEX ad_campaign_owner (advertiser_id, id),
    INDEX ad_campaign_delivery (state, ends_at, starts_at),
    INDEX ad_campaign_start_notice (state,started_notice_at,starts_at,id),
    INDEX ad_campaign_end_notice (state,finished_notice_at,ends_at,id),
    FOREIGN KEY (advertiser_id) REFERENCES ad_advertisers(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    CHECK (starts_at < ends_at AND weight BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_campaign_slots (
    campaign_id bigint unsigned NOT NULL,
    placement_id smallint unsigned NOT NULL,
    PRIMARY KEY (campaign_id,placement_id),
    INDEX ad_slot_candidates (placement_id,campaign_id),
    FOREIGN KEY (campaign_id) REFERENCES ad_campaigns(id),
    FOREIGN KEY (placement_id) REFERENCES ad_placements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_creatives (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    advertiser_id bigint unsigned NOT NULL,
    previous_id bigint unsigned NULL,
    format varchar(24) CHARACTER SET ascii NOT NULL,
    device enum('all','desktop','tablet','mobile') NOT NULL,
    state enum('submitted','approved','changes','rejected','blocked') NOT NULL DEFAULT 'submitted',
    destination varchar(2048) NOT NULL,
    title varchar(100) NOT NULL,
    description varchar(180) NULL,
    cta varchar(36) NOT NULL,
    alt varchar(180) NOT NULL,
    storage_key varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    width smallint unsigned NULL,
    height smallint unsigned NULL,
    bytes int unsigned NULL,
    sha256 char(64) CHARACTER SET ascii NULL,
    logo_key varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    logo_sha256 char(64) CHARACTER SET ascii NULL,
    created_at datetime NOT NULL,
    INDEX ad_creative_owner (advertiser_id,id),
    FOREIGN KEY (advertiser_id) REFERENCES ad_advertisers(id),
    FOREIGN KEY (previous_id) REFERENCES ad_creatives(id),
    FOREIGN KEY (format) REFERENCES ad_formats(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_campaign_creatives (
    campaign_id bigint unsigned NOT NULL,
    creative_id bigint unsigned NOT NULL,
    PRIMARY KEY (campaign_id, creative_id),
    FOREIGN KEY (campaign_id) REFERENCES ad_campaigns(id),
    FOREIGN KEY (creative_id) REFERENCES ad_creatives(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_bookings (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    campaign_id bigint unsigned NOT NULL,
    order_id bigint unsigned NULL UNIQUE,
    state enum('held','confirmed','expired','cancelled','review','refunded') NOT NULL,
    sale_mode enum('rotation','exclusive') NOT NULL,
    hold_until datetime NOT NULL,
    starts_at datetime NOT NULL,
    ends_at datetime NOT NULL,
    created_at datetime NOT NULL,
    INDEX ad_booking_campaign (campaign_id,state,hold_until),
    INDEX ad_booking_expire (state,hold_until,id),
    FOREIGN KEY (campaign_id) REFERENCES ad_campaigns(id),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id),
    CHECK (starts_at < ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_booking_slots (
    booking_id bigint unsigned NOT NULL,
    placement_id smallint unsigned NOT NULL,
    PRIMARY KEY (placement_id,booking_id),
    FOREIGN KEY (booking_id) REFERENCES ad_bookings(id),
    FOREIGN KEY (placement_id) REFERENCES ad_placements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_reschedules (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    booking_id bigint unsigned NOT NULL,
    operator_id bigint unsigned NOT NULL,
    starts_at datetime NOT NULL,
    ends_at datetime NOT NULL,
    proposed_at datetime NOT NULL,
    accepted_by bigint unsigned NULL,
    accepted_at datetime NULL,
    INDEX ad_reschedule_lookup (booking_id,id DESC),
    FOREIGN KEY (booking_id) REFERENCES ad_bookings(id),
    FOREIGN KEY (operator_id) REFERENCES users(id),
    FOREIGN KEY (accepted_by) REFERENCES users(id),
    CHECK (starts_at < ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_audit (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    campaign_id bigint unsigned NULL,
    actor_id bigint unsigned NULL,
    action varchar(48) CHARACTER SET ascii NOT NULL,
    context json NOT NULL,
    created_at datetime NOT NULL,
    INDEX ad_audit_campaign (campaign_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    token_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    campaign_id bigint unsigned NOT NULL,
    creative_id bigint unsigned NOT NULL,
    placement_id smallint unsigned NOT NULL,
    category_id bigint unsigned NOT NULL DEFAULT 0,
    location_id bigint unsigned NOT NULL DEFAULT 0,
    device enum('desktop','tablet','mobile') NOT NULL,
    day date NOT NULL,
    kind enum('loaded','visible','click','click_invalid','invalid','adjustment') NOT NULL,
    reason varchar(24) CHARACTER SET ascii NOT NULL DEFAULT '',
    identity char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    cost_milli_grosze int NOT NULL DEFAULT 0,
    units tinyint NOT NULL DEFAULT 0,
    created_at datetime NOT NULL,
    processed boolean NOT NULL DEFAULT false,
    retained boolean GENERATED ALWAYS AS (identity IS NOT NULL) STORED,
    INDEX ad_event_pending (processed,id),
    INDEX ad_event_retention (retained,day,id),
    UNIQUE KEY ad_event_token (token_id,kind),
    INDEX ad_event_limit (campaign_id,day,identity,kind,id),
    INDEX ad_event_day (day,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_rollup_state (
    id tinyint unsigned PRIMARY KEY,
    generation int unsigned NOT NULL DEFAULT 1,
    last_event_id bigint unsigned NOT NULL DEFAULT 0,
    rebuild_generation int unsigned NULL,
    rebuild_cursor bigint unsigned NOT NULL DEFAULT 0,
    updated_at datetime NULL,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_daily (
    generation int unsigned NOT NULL,
    campaign_id bigint unsigned NOT NULL,
    day date NOT NULL,
    placement_id smallint unsigned NOT NULL,
    creative_id bigint unsigned NOT NULL,
    category_id bigint unsigned NOT NULL,
    location_id bigint unsigned NOT NULL,
    device enum('desktop','tablet','mobile') NOT NULL,
    loaded bigint unsigned NOT NULL DEFAULT 0,
    visible bigint unsigned NOT NULL DEFAULT 0,
    clicks bigint unsigned NOT NULL DEFAULT 0,
    rejected_clicks bigint unsigned NOT NULL DEFAULT 0,
    invalid bigint unsigned NOT NULL DEFAULT 0,
    units bigint NOT NULL DEFAULT 0,
    cost_milli_grosze bigint NOT NULL DEFAULT 0,
    PRIMARY KEY (generation,campaign_id,day,placement_id,creative_id,category_id,location_id,device),
    INDEX ad_reports_date (generation,day,campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE finance_prices
    ADD COLUMN ad_placement_id smallint unsigned NULL,
    ADD COLUMN ad_location_id bigint unsigned NULL,
    ADD COLUMN ad_device varchar(8) CHARACTER SET ascii NULL,
    ADD COLUMN ad_days smallint unsigned NULL;

ALTER TABLE mon_finance_state
    ADD generation int unsigned NOT NULL DEFAULT 1,
    ADD rebuild_generation int unsigned NULL,
    ADD rebuild_next date NULL;

ALTER TABLE mon_finance_days
    ADD generation int unsigned NOT NULL DEFAULT 1,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (mode,generation,day);

ALTER TABLE mon_finance_products
    ADD generation int unsigned NOT NULL DEFAULT 1,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (mode,generation,day,sku,tax_code,tax_basis_points);

ALTER TABLE finance_orders ADD INDEX finance_orders_created_cursor (mode,created_at,id);

ALTER TABLE finance_refunds ADD INDEX finance_refunds_confirmed_cursor (confirmed_at,id);

ALTER TABLE finance_settlements ADD INDEX finance_settlement_cursor (mode,settled_on,id);

CREATE TABLE mon_finance_work (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') PRIMARY KEY,
    generation int unsigned NOT NULL,
    day date NOT NULL,
    revision char(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    phase tinyint unsigned NOT NULL,
    cursor_at varchar(26) CHARACTER SET ascii NULL,
    cursor_id bigint unsigned NOT NULL,
    totals json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_finance_work_items (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    sku varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    tax_code varchar(12) CHARACTER SET ascii NOT NULL,
    tax_basis_points smallint unsigned NOT NULL,
    quantity bigint unsigned NOT NULL,
    gross bigint unsigned NOT NULL,
    net bigint unsigned NOT NULL,
    tax bigint unsigned NOT NULL,
    PRIMARY KEY (mode,sku,tax_code,tax_basis_points)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_sponsored_briefs (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    advertiser_id bigint unsigned NOT NULL,
    product_id bigint unsigned NOT NULL,
    order_id bigint unsigned NULL UNIQUE,
    creative_id bigint unsigned NULL,
    editor_id bigint unsigned NULL,
    subject varchar(140) NOT NULL,
    instructions varchar(1800) NOT NULL,
    state enum('draft','commissioned','review','approved','rejected') NOT NULL,
    planned_at datetime NULL,
    decided_at datetime NULL,
    created_at datetime NOT NULL,
    updated_at datetime NOT NULL,
    INDEX ad_brief_queue (state,id),
    FOREIGN KEY (advertiser_id) REFERENCES ad_advertisers(id),
    FOREIGN KEY (product_id) REFERENCES finance_products(id),
    FOREIGN KEY (order_id) REFERENCES finance_orders(id),
    FOREIGN KEY (creative_id) REFERENCES ad_creatives(id),
    FOREIGN KEY (editor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
