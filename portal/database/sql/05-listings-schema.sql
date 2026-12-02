ALTER TABLE listings
    MODIFY location_id bigint unsigned NULL,
    MODIFY status ENUM('draft','awaiting_payment','awaiting_moderation','needs_changes','approved','published','paused','rejected','reserved','completed','expired','archived','deleted') NOT NULL DEFAULT 'draft',
    ADD company_id bigint unsigned NULL,
    ADD kind varchar(24) NOT NULL DEFAULT 'other',
    ADD slug varchar(170) NULL,
    ADD price_mode varchar(20) NOT NULL DEFAULT 'fixed',
    ADD price_to_grosze int unsigned NULL,
    ADD product_condition varchar(20) NULL,
    ADD postal_code char(6) NULL,
    ADD latitude decimal(4,2) NULL,
    ADD longitude decimal(5,2) NULL,
    ADD visibility ENUM('public','unlisted') NOT NULL DEFAULT 'public',
    ADD phone_cipher text NULL,
    ADD parameters json NULL,
    ADD draft_data json NULL,
    ADD progress tinyint unsigned NOT NULL DEFAULT 1,
    ADD edit_version int unsigned NOT NULL DEFAULT 1,
    ADD creation_key varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD moderation_status ENUM('unreviewed','pending','approved','rejected','changes','automatic') NOT NULL DEFAULT 'unreviewed',
    ADD decision_reason varchar(500) NULL,
    ADD archive_reason varchar(500) NULL,
    ADD popularity bigint unsigned NOT NULL DEFAULT 0,
    ADD catalog_active tinyint unsigned GENERATED ALWAYS AS (status IN ('published','reserved')) VIRTUAL,
    ADD catalog_company tinyint unsigned GENERATED ALWAYS AS (company_id IS NOT NULL) VIRTUAL,
    ADD cover_image_id bigint unsigned NULL,
    ADD UNIQUE KEY listings_creation (owner_id,creation_key),
    ADD INDEX listings_owner_state (owner_id,status,expires_at,id),
    ADD INDEX listings_catalog_latest (catalog_active,visibility,published_at,id),
    ADD INDEX listings_catalog_category (category_id,catalog_active,visibility,published_at,id),
    ADD INDEX listings_catalog_location (location_id,catalog_active,visibility,published_at,id),
    ADD INDEX listings_catalog_owner (owner_id,catalog_active,visibility,published_at,id),
    ADD INDEX listings_catalog_company (catalog_active,visibility,catalog_company,published_at,id),
    ADD INDEX listings_popular (catalog_active,visibility,popularity,published_at,id),
    ADD INDEX listings_company_state (company_id,status,id),
    ADD CONSTRAINT listings_company_fk FOREIGN KEY (company_id) REFERENCES company_profiles(user_id) ON DELETE SET NULL;

CREATE TABLE category_listing_rules (
    category_id bigint unsigned PRIMARY KEY,
    policy json NOT NULL,
    definitions json NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_images (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    file_key char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    bytes int unsigned NOT NULL,
    width smallint unsigned NOT NULL,
    height smallint unsigned NOT NULL,
    position tinyint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    deleted_at datetime(6) NULL,
    INDEX listing_images_order (listing_id,deleted_at,position,id),
    INDEX listing_images_cleanup (deleted_at,id),
    CONSTRAINT listing_images_listing_fk FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listings ADD CONSTRAINT listings_cover_image_fk FOREIGN KEY (cover_image_id) REFERENCES listing_images(id) ON DELETE SET NULL;

CREATE TABLE listing_revisions (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    revision int unsigned NOT NULL,
    snapshot json NOT NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY listing_revision (listing_id,revision),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    action varchar(40) NOT NULL,
    old_status varchar(24) NOT NULL,
    new_status varchar(24) NOT NULL,
    reason varchar(500) NULL,
    internal_note varchar(500) NULL,
    event_key varchar(96) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    created_at datetime(6) NOT NULL,
    INDEX listing_events_history (listing_id,id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_publication_grants (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    category_id bigint unsigned NOT NULL,
    kind varchar(24) NOT NULL,
    source_reference varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    amount_grosze int unsigned NOT NULL,
    expires_at datetime(6) NOT NULL,
    consumed_at datetime(6) NULL,
    INDEX listing_grants_lookup (listing_id,user_id,consumed_at,expires_at),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_publications (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    policy_category_id bigint unsigned NOT NULL,
    revision_id bigint unsigned NULL,
    grant_id bigint unsigned NULL UNIQUE,
    kind varchar(24) NOT NULL,
    created_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    INDEX listing_publications_quota (user_id,policy_category_id,created_at),
    INDEX listing_publications_history (listing_id,id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (policy_category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (revision_id) REFERENCES listing_revisions(id) ON DELETE RESTRICT,
    FOREIGN KEY (grant_id) REFERENCES listing_publication_grants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_favorites (
    user_id bigint unsigned NOT NULL,
    listing_id bigint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (user_id,listing_id),
    INDEX listing_favorites_date (user_id,created_at,listing_id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_reports (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    listing_id bigint unsigned NOT NULL,
    user_id bigint unsigned NULL,
    moderator_id bigint unsigned NULL,
    reason varchar(30) NOT NULL,
    description varchar(1500) NOT NULL,
    contact_cipher text NULL,
    receipt_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fingerprint char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    status ENUM('open','dismissed','resolved','appealed') NOT NULL DEFAULT 'open',
    decision varchar(600) NULL,
    internal_note varchar(600) NULL,
    appeal varchar(1000) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX listing_reports_queue (status,id),
    INDEX listing_reports_owner (user_id,id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (moderator_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_daily_stats (
    listing_id bigint unsigned NOT NULL,
    day date NOT NULL,
    views int unsigned NOT NULL DEFAULT 0,
    visitors int unsigned NOT NULL DEFAULT 0,
    favorites int unsigned NOT NULL DEFAULT 0,
    reveals int unsigned NOT NULL DEFAULT 0,
    calls int unsigned NOT NULL DEFAULT 0,
    shares int unsigned NOT NULL DEFAULT 0,
    changed boolean NOT NULL DEFAULT TRUE,
    PRIMARY KEY (listing_id,day),
    INDEX listing_daily_stats_dirty (changed,listing_id,day),
    INDEX listing_daily_stats_retention (day,listing_id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_imports (
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id bigint unsigned NOT NULL,
    contents mediumtext NOT NULL,
    processed int unsigned NOT NULL DEFAULT 0,
    created_at datetime(6) NOT NULL,
    finished_at datetime(6) NULL,
    INDEX listing_imports_cleanup (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
