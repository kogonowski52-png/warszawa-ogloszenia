CREATE TABLE company_settings (
    id tinyint unsigned PRIMARY KEY,
    options json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_tiers (
    code varchar(16) CHARACTER SET ascii PRIMARY KEY,
    label varchar(50) NOT NULL,
    monthly_grosze int unsigned NOT NULL,
    rules json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_sites (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    profile_user_id bigint unsigned NULL UNIQUE,
    owner_id bigint unsigned NOT NULL,
    nip char(10) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    registry json NOT NULL,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    name varchar(160) NOT NULL,
    state ENUM('draft','published','suspended') NOT NULL DEFAULT 'draft',
    submission ENUM('editing','pending','changes') NOT NULL DEFAULT 'editing',
    draft_version int unsigned NOT NULL DEFAULT 1,
    published_version int unsigned NOT NULL DEFAULT 0,
    draft_data json NOT NULL,
    public_data json NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    lat decimal(8,5) NULL,
    lng decimal(8,5) NULL,
    radius_km smallint unsigned NULL,
    verified_until datetime(6) NULL,
    published_at datetime(6) NULL,
    rating_count int unsigned NOT NULL DEFAULT 0,
    rating_total int unsigned NOT NULL DEFAULT 0,
    rating_rank decimal(5,3) NOT NULL DEFAULT 0,
    rating_summary json NULL,
    views_count bigint unsigned NOT NULL DEFAULT 0,
    has_phone boolean NOT NULL DEFAULT FALSE,
    has_website boolean NOT NULL DEFAULT FALSE,
    has_portfolio boolean NOT NULL DEFAULT FALSE,
    search_text text NOT NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX company_browse (state,published_at DESC,id DESC),
    INDEX company_location (state,location_id,published_at DESC,id DESC),
    INDEX company_category (state,category_id,published_at DESC,id DESC),
    INDEX company_rating (state,rating_rank DESC,rating_count DESC,id DESC),
    INDEX company_review_count (state,rating_count DESC,id DESC),
    INDEX company_popular (state,views_count DESC,id DESC),
    INDEX company_geo (state,lat,lng,id),
    INDEX company_pending (submission,updated_at,id),
    INDEX company_owner (owner_id,id),
    FULLTEXT INDEX company_text (name,search_text),
    FOREIGN KEY (profile_user_id) REFERENCES company_profiles(user_id) ON DELETE SET NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT,
    CHECK ((lat IS NULL AND lng IS NULL) OR (lat IS NOT NULL AND lng IS NOT NULL AND lat BETWEEN -90 AND 90 AND lng BETWEEN -180 AND 180))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_categories (
    category_id bigint unsigned PRIMARY KEY,
    allowed boolean NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_topics (
    company_id bigint unsigned NOT NULL,
    category_id bigint unsigned NOT NULL,
    PRIMARY KEY (company_id,category_id),
    INDEX company_topic_directory (category_id,company_id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_areas (
    company_id bigint unsigned NOT NULL,
    location_id bigint unsigned NOT NULL,
    PRIMARY KEY (company_id,location_id),
    INDEX company_area_directory (location_id,company_id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_hours (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    weekday tinyint unsigned NOT NULL DEFAULT 0,
    holiday date NULL,
    start_minute smallint unsigned NULL,
    end_minute smallint unsigned NULL,
    INDEX company_regular_times (company_id,weekday,holiday),
    INDEX company_special_times (company_id,holiday),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    CHECK (weekday BETWEEN 0 AND 7),
    CHECK ((start_minute IS NULL AND end_minute IS NULL) OR (start_minute >= 0 AND end_minute <= 1440 AND start_minute < end_minute))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_entries (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    kind ENUM('service','price','project','branch','certificate') NOT NULL,
    title varchar(140) NOT NULL,
    draft_data json NOT NULL,
    public_data json NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    position smallint unsigned NOT NULL DEFAULT 0,
    public_position smallint unsigned NOT NULL DEFAULT 0,
    removed_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX company_public_entries (company_id,kind,public_position,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_members (
    company_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    role ENUM('manager','employee','support','editor','billing') NOT NULL,
    capabilities json NULL,
    joined_at datetime(6) NOT NULL,
    revoked_at datetime(6) NULL,
    PRIMARY KEY (company_id,user_id),
    INDEX company_member_access (user_id,revoked_at,company_id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_grants (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    tier varchar(16) CHARACTER SET ascii NOT NULL,
    actor_id bigint unsigned NOT NULL,
    reason varchar(400) NOT NULL,
    starts_at datetime(6) NOT NULL,
    ends_at datetime(6) NOT NULL,
    revoked_at datetime(6) NULL,
    INDEX company_grant_window (company_id,revoked_at,ends_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (tier) REFERENCES company_tiers(code) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_invites (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    kind ENUM('team','review','transfer') NOT NULL,
    actor_id bigint unsigned NOT NULL,
    recipient_id bigint unsigned NOT NULL,
    token_hash char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    data json NOT NULL,
    created_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    used_at datetime(6) NULL,
    revoked_at datetime(6) NULL,
    INDEX company_invite_limits (company_id,kind,created_at,id),
    INDEX company_invite_recipient (company_id,kind,recipient_id,created_at),
    INDEX company_invite_expiry (expires_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_reviews (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    basis ENUM('account','portal_contact','confirmed_service') NOT NULL,
    state ENUM('pending','published','rejected','hidden') NOT NULL DEFAULT 'pending',
    rating tinyint unsigned NOT NULL,
    body varchar(2500) NOT NULL,
    scores json NOT NULL,
    answer varchar(1500) NULL,
    answer_pending varchar(1500) NULL,
    flag varchar(80) NULL,
    fingerprint char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    published_at datetime(6) NULL,
    UNIQUE KEY company_review_experience (company_id,user_id),
    INDEX company_review_public (company_id,state,published_at DESC,id DESC),
    INDEX company_review_queue (state,updated_at,id),
    INDEX company_review_fingerprint (fingerprint,created_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_review_history (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    review_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    action varchar(30) CHARACTER SET ascii NOT NULL,
    details json NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX company_review_timeline (review_id,id),
    FOREIGN KEY (review_id) REFERENCES company_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_cases (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    review_id bigint unsigned NULL,
    requester_id bigint unsigned NOT NULL,
    moderator_id bigint unsigned NULL,
    kind ENUM('verify','ownership','profile_report','review_report','review_appeal') NOT NULL,
    state ENUM('pending','details','approved','rejected','revoked','expired') NOT NULL DEFAULT 'pending',
    note varchar(900) NOT NULL,
    owner_note varchar(900) NULL,
    decision varchar(600) NULL,
    checks json NULL,
    expires_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX company_cases_queue (kind,state,id),
    INDEX company_cases_actor (company_id,requester_id,kind,id),
    INDEX company_cases_expiry (state,expires_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (review_id) REFERENCES company_reviews(id) ON DELETE SET NULL,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (moderator_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_changes (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    action varchar(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    detail json NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX company_changes_feed (company_id,id DESC),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_assets (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    company_id bigint unsigned NOT NULL,
    entry_id bigint unsigned NULL,
    review_id bigint unsigned NULL,
    uploader_id bigint unsigned NOT NULL,
    kind ENUM('logo','cover','gallery','entry','review') NOT NULL,
    label ENUM('main','before','after','other') NOT NULL DEFAULT 'other',
    public_label ENUM('main','before','after','other') NULL,
    position smallint unsigned NOT NULL DEFAULT 0,
    public_position smallint unsigned NULL,
    file_key char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    bytes int unsigned NOT NULL,
    width smallint unsigned NOT NULL,
    height smallint unsigned NOT NULL,
    published_at datetime(6) NULL,
    removed_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    INDEX company_asset_feed (company_id,kind,entry_id,review_id,public_position,id),
    INDEX company_assets_cleanup (removed_at,published_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (entry_id) REFERENCES company_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (review_id) REFERENCES company_reviews(id) ON DELETE RESTRICT,
    FOREIGN KEY (uploader_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_favorites (
    company_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (company_id,user_id),
    INDEX company_favorites_account (user_id,created_at DESC,company_id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_favorite_updates (
    company_id bigint unsigned PRIMARY KEY,
    revision int unsigned NOT NULL,
    last_user_id bigint unsigned NOT NULL DEFAULT 0,
    published_at datetime(6) NOT NULL,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE message_threads
    MODIFY listing_id bigint unsigned NULL,
    ADD company_site_id bigint unsigned NULL,
    ADD company_service_id bigint unsigned NULL,
    ADD company_service_key bigint unsigned NOT NULL DEFAULT 0,
    ADD company_assignee_id bigint unsigned NULL,
    ADD company_state ENUM('new','working','answered','closed') NULL,
    ADD company_important boolean NOT NULL DEFAULT FALSE,
    ADD UNIQUE KEY company_conversation (company_site_id,owner_id,initiator_id,company_service_key),
    ADD INDEX company_inbox_order (company_site_id,owner_id,activity_at DESC,id DESC),
    ADD INDEX company_inbox_assignee (company_site_id,company_assignee_id,activity_at DESC,id DESC),
    ADD FOREIGN KEY (company_site_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (company_service_id) REFERENCES company_entries(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (company_assignee_id) REFERENCES users(id) ON DELETE SET NULL,
    ADD CONSTRAINT message_context CHECK ((listing_id IS NOT NULL AND company_site_id IS NULL) OR (listing_id IS NULL AND company_site_id IS NOT NULL));

ALTER TABLE messages
    ADD operator_id bigint unsigned NULL,
    ADD FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE listings
    ADD company_site_id bigint unsigned NULL,
    ADD INDEX company_public_listings (company_site_id,catalog_active,published_at DESC,id DESC),
    ADD FOREIGN KEY (company_site_id) REFERENCES company_sites(id) ON DELETE RESTRICT;

CREATE TABLE company_inquiries (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    thread_id bigint unsigned NOT NULL,
    customer_id bigint unsigned NOT NULL,
    client_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    location_id bigint unsigned NULL,
    budget_grosze bigint unsigned NULL,
    requested_on date NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY company_inquiry_unique (company_id,customer_id,client_key),
    INDEX company_inquiry_stats (company_id,created_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE,
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_notes (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    thread_id bigint unsigned NOT NULL,
    author_id bigint unsigned NOT NULL,
    body varchar(1000) NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX company_thread_notes (thread_id,id DESC),
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_reply_templates (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    name varchar(60) NOT NULL,
    body varchar(1000) NOT NULL,
    UNIQUE KEY company_template_name (company_id,name),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_metric_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    company_id bigint unsigned NOT NULL,
    day date NOT NULL,
    kind varchar(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    visitor char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    processed boolean NOT NULL DEFAULT FALSE,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY company_metric_unique (company_id,day,kind,visitor),
    INDEX company_metrics_pending (processed,id),
    INDEX company_metrics_expiry (created_at,id),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_daily_metrics (
    company_id bigint unsigned NOT NULL,
    day date NOT NULL,
    kind varchar(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    total int unsigned NOT NULL,
    PRIMARY KEY (company_id,day,kind),
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
