ALTER TABLE listings ADD bumped_at datetime(6) NULL,
    ADD publication_intent enum('publication','renewal') NOT NULL DEFAULT 'publication';
ALTER TABLE listing_publication_grants ADD purpose enum('any','publication','renewal') NOT NULL DEFAULT 'any';
ALTER TABLE company_grants ADD origin enum('manual','purchase','subscription','trial','bundle') NOT NULL DEFAULT 'manual',
    ADD rules_snapshot json NULL, ADD term_days smallint unsigned NULL, ADD term_months tinyint unsigned NULL, ADD scheduled_notice_at datetime(6) NULL,
    ADD start_notice_at datetime(6) NULL, ADD end_notice_at datetime(6) NULL,
    ADD INDEX company_subscription_due (origin,revoked_at,scheduled_notice_at,ends_at,id),
    ADD INDEX company_subscription_started (origin,revoked_at,start_notice_at,starts_at,id),
    ADD INDEX company_subscription_ended (origin,revoked_at,end_notice_at,ends_at,id),
    ADD INDEX company_subscription_sales (origin,revoked_at,starts_at,ends_at,id);
ALTER TABLE lead_grants ADD component_slot tinyint unsigned NOT NULL DEFAULT 0,
    ADD UNIQUE KEY lead_finance_component (finance_item_id,component_slot);
ALTER TABLE lead_grants DROP INDEX finance_item_id;
ALTER TABLE finance_coupons ADD first_purchase_only tinyint(1) NOT NULL DEFAULT 0;

CREATE TABLE mon_settings (
    id tinyint unsigned PRIMARY KEY,
    options json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_audit (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    actor_id bigint unsigned NULL,
    action varchar(48) CHARACTER SET ascii NOT NULL,
    entity_id bigint unsigned NULL,
    details json NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX mon_history (action,id DESC),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_credits (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    source_key varchar(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    finance_item_id bigint unsigned NULL,
    authority_id bigint unsigned NOT NULL,
    company_id bigint unsigned NULL,
    category_id bigint unsigned NULL,
    kind enum('publication','photos','listing_promo','company_promo') NOT NULL,
    options json NOT NULL,
    total smallint unsigned NOT NULL,
    remaining smallint unsigned NOT NULL,
    starts_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    revoked_at datetime(6) NULL,
    INDEX mon_credit_wallet (authority_id,kind,revoked_at,expires_at,id),
    FOREIGN KEY (finance_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CHECK (total > 0 AND remaining <= total AND expires_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_credit_uses (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    credit_id bigint unsigned NOT NULL,
    listing_id bigint unsigned NULL,
    company_id bigint unsigned NULL,
    actor_id bigint unsigned NOT NULL,
    kind enum('publication','photos','listing_promo','company_promo') NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX mon_credit_use_listing (listing_id,kind,id),
    FOREIGN KEY (credit_id) REFERENCES mon_credits(id) ON DELETE RESTRICT,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (listing_id IS NOT NULL OR company_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listing_publications ADD credit_use_id bigint unsigned NULL UNIQUE,
    ADD purpose enum('publication','renewal') NOT NULL DEFAULT 'publication',
    ADD FOREIGN KEY (credit_use_id) REFERENCES mon_credit_uses(id) ON DELETE RESTRICT;

CREATE TABLE mon_promotions (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    source_key varchar(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    finance_item_id bigint unsigned NULL,
    credit_use_id bigint unsigned NULL,
    authority_id bigint unsigned NOT NULL,
    listing_id bigint unsigned NULL,
    company_id bigint unsigned NULL,
    entry_id bigint unsigned NULL,
    variant varchar(24) CHARACTER SET ascii NOT NULL,
    duration_hours smallint unsigned NOT NULL,
    state enum('pending_review','scheduled','running','paused','ended','cancelled','review','refunded') NOT NULL,
    requested_at datetime(6) NULL,
    starts_at datetime(6) NULL,
    ends_at datetime(6) NULL,
    paused_at datetime(6) NULL,
    remaining_seconds int unsigned NULL,
    next_check_at datetime(6) NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    created_at datetime(6) NOT NULL,
    INDEX mon_promo_tick (next_check_at,id),
    INDEX mon_promo_expiry (state,ends_at,id),
    INDEX mon_promo_listing (listing_id,state,id),
    INDEX mon_promo_company (company_id,state,id),
    INDEX mon_promo_entry (entry_id,state,id),
    INDEX mon_promo_wallet (authority_id,id DESC),
    FOREIGN KEY (finance_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT,
    FOREIGN KEY (credit_use_id) REFERENCES mon_credit_uses(id) ON DELETE RESTRICT,
    FOREIGN KEY (entry_id) REFERENCES company_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    CHECK ((listing_id IS NULL) <> (company_id IS NULL)),
    CHECK (duration_hours BETWEEN 24 AND 720),
    CHECK (ends_at IS NULL OR ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_promotion_slots (
    promotion_id bigint unsigned NOT NULL,
    surface varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    rotation int unsigned NOT NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    PRIMARY KEY (promotion_id,surface),
    INDEX mon_slot_rotation (surface,rotation,promotion_id),
    INDEX mon_slot_category (surface,category_id,rotation,promotion_id),
    INDEX mon_slot_location (surface,location_id,rotation,promotion_id),
    FOREIGN KEY (promotion_id) REFERENCES mon_promotions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_promotion_daily (
    promotion_id bigint unsigned NOT NULL,
    day date NOT NULL,
    surface varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    impressions bigint unsigned NOT NULL DEFAULT 0,
    clicks bigint unsigned NOT NULL DEFAULT 0,
    favorites bigint unsigned NOT NULL DEFAULT 0,
    visitors bigint unsigned NOT NULL DEFAULT 0,
    views bigint unsigned NOT NULL DEFAULT 0,
    threads bigint unsigned NOT NULL DEFAULT 0,
    contacts bigint unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (promotion_id,day,surface),
    INDEX mon_promo_metrics_day (day,surface,promotion_id),
    FOREIGN KEY (promotion_id) REFERENCES mon_promotions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_promotion_events (
    promotion_id bigint unsigned NOT NULL,
    day date NOT NULL,
    surface varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    kind enum('impressions','clicks','favorites','contacts','visitors','views','threads') NOT NULL,
    visitor char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (promotion_id,day,surface,kind,visitor),
    INDEX mon_event_retention (day,promotion_id),
    FOREIGN KEY (promotion_id) REFERENCES mon_promotions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_subscription_preferences (
    company_id bigint unsigned PRIMARY KEY,
    authority_id bigint unsigned NOT NULL,
    renewal_sku varchar(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
    cancelled_at datetime(6) NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_trials (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL UNIQUE,
    authority_id bigint unsigned NOT NULL UNIQUE,
    legal_hash char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    grant_id bigint unsigned NOT NULL UNIQUE,
    granted_at datetime(6) NOT NULL,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (grant_id) REFERENCES company_grants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_referral_codes (
    authority_id bigint unsigned PRIMARY KEY,
    code char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    consent_at datetime(6) NOT NULL,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_referrals (
    invitee_id bigint unsigned PRIMARY KEY,
    authority_id bigint unsigned NOT NULL,
    order_id bigint unsigned NULL UNIQUE,
    reward_credit_id bigint unsigned NULL UNIQUE,
    consent_at datetime(6) NOT NULL,
    eligible_at datetime(6) NULL,
    rewarded_at datetime(6) NULL,
    revoked_at datetime(6) NULL,
    INDEX mon_referral_due (rewarded_at,revoked_at,eligible_at,invitee_id),
    FOREIGN KEY (invitee_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES mon_referral_codes(authority_id) ON DELETE RESTRICT,
    FOREIGN KEY (order_id) REFERENCES finance_orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (reward_credit_id) REFERENCES mon_credits(id) ON DELETE RESTRICT,
    CHECK (invitee_id <> authority_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_finance_state (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') PRIMARY KEY,
    first_day date NOT NULL,
    next_day date NOT NULL,
    updated_at datetime(6) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_finance_dirty (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    day date NOT NULL,
    revision char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (mode,day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_finance_days (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    day date NOT NULL,
    orders bigint unsigned NOT NULL,
    failed bigint unsigned NOT NULL,
    paid bigint unsigned NOT NULL,
    gross bigint unsigned NOT NULL,
    net bigint unsigned NOT NULL,
    tax bigint unsigned NOT NULL,
    refunds bigint unsigned NOT NULL,
    payments bigint unsigned NOT NULL,
    refund_count bigint unsigned NOT NULL,
    settled_count bigint unsigned NOT NULL,
    settled_fees bigint unsigned NOT NULL,
    settled_net bigint NOT NULL,
    updated_at datetime(6) NOT NULL,
    PRIMARY KEY (mode,day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE mon_finance_products (
    mode enum('SANDBOX','AUTOMATED_TEST','LIVE') NOT NULL,
    day date NOT NULL,
    sku varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    tax_code varchar(12) CHARACTER SET ascii NOT NULL,
    tax_basis_points smallint unsigned NOT NULL,
    quantity bigint unsigned NOT NULL,
    gross bigint unsigned NOT NULL,
    net bigint unsigned NOT NULL,
    tax bigint unsigned NOT NULL,
    PRIMARY KEY (mode,day,sku,tax_code,tax_basis_points)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
