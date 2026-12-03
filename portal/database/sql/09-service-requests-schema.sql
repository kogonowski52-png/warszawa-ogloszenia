CREATE TABLE request_market_settings (
    id tinyint unsigned PRIMARY KEY,
    options JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_form_sets (
    code varchar(40) CHARACTER SET ascii PRIMARY KEY,
    name varchar(120) NOT NULL,
    fields JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_category_forms (
    category_id bigint unsigned PRIMARY KEY,
    enabled boolean NOT NULL DEFAULT TRUE,
    form_code varchar(40) CHARACTER SET ascii NULL,
    fields JSON NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (form_code) REFERENCES request_form_sets(code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE service_requests (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    owner_id bigint unsigned NULL,
    guest_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    creation_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    state ENUM('draft','pending','changes','rejected','active','paused','closed','selected','in_progress','submitted','completed','cancelled','expired','archived') NOT NULL DEFAULT 'draft',
    review_state ENUM('editing','pending','changes','rejected') NOT NULL DEFAULT 'editing',
    draft_version int unsigned NOT NULL DEFAULT 1,
    published_version int unsigned NOT NULL DEFAULT 0,
    draft_data JSON NOT NULL,
    public_data JSON NULL,
    title varchar(150) NULL,
    slug varchar(90) CHARACTER SET ascii NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    lat decimal(8,5) NULL,
    lng decimal(8,5) NULL,
    search_text TEXT NOT NULL,
    fingerprint char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    budget_public_low bigint unsigned NULL,
    budget_public_high bigint unsigned NULL,
    schedule ENUM('urgent','soon','specific','range','flexible','agreed') NULL,
    remote_work boolean NOT NULL DEFAULT FALSE,
    public_listing boolean NOT NULL DEFAULT TRUE,
    public_cover char(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
    offer_count int unsigned NOT NULL DEFAULT 0,
    first_offer_at datetime(6) NULL,
    active_award_id bigint unsigned NULL,
    flags JSON NULL,
    published_at datetime(6) NULL,
    closes_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX request_feed (public_listing,state,published_at DESC,id DESC),
    INDEX request_latest (public_listing,published_at DESC,id DESC),
    INDEX request_guest_retention (owner_id,updated_at,id),
    INDEX request_reporting (created_at,owner_id,published_at,state,closes_at,first_offer_at,offer_count),
    INDEX request_category (category_id,state,published_at DESC,id DESC),
    INDEX request_local (location_id,state,published_at DESC,id DESC),
    INDEX request_bounds (public_listing,state,lat,lng,id),
    INDEX request_close (state,closes_at,id),
    INDEX request_owner (owner_id,state,id DESC),
    INDEX request_moderation (review_state,updated_at,id),
    INDEX request_fingerprint (fingerprint,created_at),
    FULLTEXT INDEX request_words (title,search_text),
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT,
    CHECK (owner_id IS NOT NULL OR (guest_digest IS NOT NULL AND state='draft'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_private_details (
    request_id bigint unsigned PRIMARY KEY,
    cipher TEXT NOT NULL,
    contact_version int unsigned NOT NULL DEFAULT 1,
    changed_at datetime(6) NOT NULL,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_revisions (
    request_id bigint unsigned NOT NULL,
    version int unsigned NOT NULL,
    author_id bigint unsigned NOT NULL,
    snapshot JSON NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (request_id,version),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_images (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_id bigint unsigned NOT NULL,
    upload_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    file_key char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    bytes int unsigned NOT NULL,
    width smallint unsigned NOT NULL,
    height smallint unsigned NOT NULL,
    position smallint unsigned NOT NULL,
    private boolean NOT NULL DEFAULT TRUE,
    cover boolean NOT NULL DEFAULT FALSE,
    public_position smallint unsigned NULL,
    removed_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY request_upload_once (request_id,upload_key),
    INDEX request_image_order (request_id,public_position,id),
    INDEX request_image_cleanup (removed_at,public_position,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    request_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    kind varchar(40) CHARACTER SET ascii NOT NULL,
    previous_state varchar(20) CHARACTER SET ascii NULL,
    next_state varchar(20) CHARACTER SET ascii NULL,
    details JSON NULL,
    created_at datetime(6) NOT NULL,
    INDEX request_timeline (request_id,id DESC),
    INDEX request_event_reporting (kind,created_at,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_company_preferences (
    company_id bigint unsigned PRIMARY KEY,
    authority_id bigint unsigned NOT NULL,
    enabled boolean NOT NULL DEFAULT TRUE,
    options JSON NOT NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_match_work (
    request_id bigint unsigned PRIMARY KEY,
    revision int unsigned NOT NULL,
    cursor_company bigint unsigned NOT NULL DEFAULT 0,
    notified smallint unsigned NOT NULL DEFAULT 0,
    queued_at datetime(6) NOT NULL,
    INDEX request_match_due (queued_at,request_id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_matches (
    request_id bigint unsigned NOT NULL,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    revision int unsigned NOT NULL,
    score smallint unsigned NOT NULL,
    reasons JSON NOT NULL,
    invited_at datetime(6) NULL,
    ignored_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (request_id,company_id),
    INDEX request_match_company (company_id,authority_id,score DESC,request_id DESC),
    INDEX request_match_ranking (request_id,revision,score DESC,company_id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_bookmarks (
    user_id bigint unsigned NOT NULL,
    request_id bigint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (user_id,request_id),
    INDEX request_bookmark_feed (user_id,created_at DESC,request_id DESC),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_offers (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_id bigint unsigned NOT NULL,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NOT NULL,
    state ENUM('draft','sent','viewed','waiting','negotiating','revised','withdrawn','rejected','chosen','expired') NOT NULL DEFAULT 'draft',
    state_before_selection ENUM('sent','viewed','waiting','negotiating','revised') NULL,
    draft_version int unsigned NOT NULL DEFAULT 1,
    version int unsigned NOT NULL DEFAULT 0,
    draft_data JSON NOT NULL,
    amount_grosze bigint unsigned NULL,
    start_on date NULL,
    valid_until datetime(6) NULL,
    first_sent_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    UNIQUE KEY one_company_offer (request_id,company_id,authority_id),
    INDEX request_offer_compare (request_id,state,amount_grosze,id),
    INDEX request_offer_company (company_id,authority_id,state,updated_at DESC,id),
    INDEX request_offer_expiry (state,valid_until,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_offer_versions (
    offer_id bigint unsigned NOT NULL,
    version int unsigned NOT NULL,
    request_version int unsigned NOT NULL,
    snapshot JSON NOT NULL,
    actor_id bigint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (offer_id,version),
    FOREIGN KEY (offer_id) REFERENCES request_offers(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_offer_notes (
    offer_id bigint unsigned PRIMARY KEY,
    shortlisted boolean NOT NULL DEFAULT FALSE,
    note varchar(700) NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES request_offers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_awards (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    request_id bigint unsigned NOT NULL,
    offer_id bigint unsigned NOT NULL,
    offer_version int unsigned NOT NULL,
    customer_id bigint unsigned NOT NULL,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    terms JSON NOT NULL,
    confirm_by datetime(6) NOT NULL,
    acknowledged_at datetime(6) NULL,
    reported_at datetime(6) NULL,
    completed_at datetime(6) NULL,
    cancelled_at datetime(6) NULL,
    agreed_start date NULL,
    requested_start date NULL,
    requested_by enum('customer','company') NULL,
    created_at datetime(6) NOT NULL,
    INDEX request_awards_history (request_id,id DESC),
    INDEX request_awards_reviews (customer_id,company_id,completed_at,id),
    INDEX request_awards_expire (acknowledged_at,cancelled_at,confirm_by,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE RESTRICT,
    FOREIGN KEY (offer_id,offer_version) REFERENCES request_offer_versions(offer_id,version) ON DELETE RESTRICT,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE service_requests ADD FOREIGN KEY (active_award_id) REFERENCES request_awards(id) ON DELETE RESTRICT;

CREATE TABLE request_reports (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_id bigint unsigned NOT NULL,
    reporter_id bigint unsigned NOT NULL,
    company_id bigint unsigned NULL,
    company_authority_id bigint unsigned NULL,
    access_entry_id bigint unsigned NULL,
    kind ENUM('spam','duplicate','category','privacy','fraud','contact','dispute','appeal') NOT NULL,
    state ENUM('open','details','upheld','dismissed') NOT NULL DEFAULT 'open',
    reason varchar(900) NOT NULL,
    decision varchar(600) NULL,
    reviewer_id bigint unsigned NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX request_reports_queue (state,kind,id),
    INDEX request_reports_actor (request_id,reporter_id,kind,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (company_authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE request_contact_permissions (
    request_id bigint unsigned NOT NULL,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    contact_version int unsigned NOT NULL,
    fields JSON NOT NULL,
    granted_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    revoked_at datetime(6) NULL,
    PRIMARY KEY (request_id,company_id),
    INDEX request_contact_expire (expires_at,request_id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE lead_products (
    code varchar(40) CHARACTER SET ascii PRIMARY KEY,
    name varchar(110) NOT NULL,
    kind enum('answer','contact','urgent','subscription') NOT NULL,
    units smallint unsigned NOT NULL,
    price_grosze int unsigned NOT NULL,
    max_price_grosze int unsigned NULL,
    validity_days smallint unsigned NULL,
    CHECK (max_price_grosze IS NULL OR max_price_grosze >= price_grosze)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE lead_grants (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    grant_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    kind enum('answer','contact') NOT NULL,
    source enum('administration','free') NOT NULL,
    total smallint unsigned NOT NULL,
    available smallint unsigned NOT NULL,
    reserved smallint unsigned NOT NULL DEFAULT 0,
    starts_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    INDEX lead_available (company_id,authority_id,kind,expires_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    CHECK (available + reserved <= total AND expires_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE lead_access (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    request_id bigint unsigned NOT NULL,
    company_id bigint unsigned NOT NULL,
    authority_id bigint unsigned NOT NULL,
    grant_id bigint unsigned NULL,
    kind enum('answer','contact') NOT NULL,
    state enum('reserved','consumed','released','returned') NOT NULL,
    policy varchar(20) CHARACTER SET ascii NOT NULL,
    expires_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    UNIQUE KEY lead_one_access (request_id,company_id,authority_id,kind),
    INDEX lead_company_usage (company_id,authority_id,kind,state,created_at),
    INDEX lead_reservation_expiry (state,expires_at,id),
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (authority_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (grant_id) REFERENCES lead_grants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE lead_ledger (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    grant_id bigint unsigned NULL,
    access_id bigint unsigned NULL,
    actor_id bigint unsigned NULL,
    entry_key varchar(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    kind enum('grant','reserve','consume','release','return','correction') NOT NULL,
    units smallint NOT NULL,
    reason varchar(600) NULL,
    created_at datetime(6) NOT NULL,
    INDEX lead_history (company_id,id DESC),
    INDEX lead_usage_history (access_id,kind,id DESC),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (grant_id) REFERENCES lead_grants(id) ON DELETE RESTRICT,
    FOREIGN KEY (access_id) REFERENCES lead_access(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE request_reports ADD FOREIGN KEY (access_entry_id) REFERENCES lead_ledger(id) ON DELETE RESTRICT;

ALTER TABLE message_threads
    DROP INDEX company_conversation,
    DROP CHECK message_context,
    ADD service_request_id bigint unsigned NULL,
    ADD request_offer_id bigint unsigned NULL,
    ADD request_context_key bigint unsigned GENERATED ALWAYS AS (IFNULL(service_request_id,0)) STORED,
    ADD UNIQUE KEY company_conversation (company_site_id,owner_id,initiator_id,company_service_key,request_context_key),
    ADD INDEX request_conversations (service_request_id,company_site_id,owner_id),
    ADD FOREIGN KEY (service_request_id) REFERENCES service_requests(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (request_offer_id) REFERENCES request_offers(id) ON DELETE RESTRICT,
    ADD CONSTRAINT message_context CHECK (
      (listing_id IS NOT NULL AND company_site_id IS NULL AND service_request_id IS NULL AND request_offer_id IS NULL)
      OR (listing_id IS NULL AND company_site_id IS NOT NULL AND (service_request_id IS NOT NULL OR request_offer_id IS NULL))
    );

ALTER TABLE company_reviews
    MODIFY basis ENUM('account','portal_contact','offer_received','contractor_chosen','service_reported','confirmed_service') NOT NULL;
