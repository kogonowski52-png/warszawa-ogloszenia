CREATE TABLE admin_audit_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    correlation char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    actor_id bigint unsigned NULL,
    operation varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    object_type varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    object_key varchar(72) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fields json NOT NULL,
    reason varchar(600) NULL,
    result varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    occurred_at datetime(6) NOT NULL,
    INDEX admin_audit_actor (actor_id, id DESC),
    INDEX admin_audit_operation (operation, id DESC),
    INDEX admin_audit_correlation (correlation),
    INDEX admin_audit_object (object_type, object_key, id DESC),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE portal_appearance_versions (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    actor_id bigint unsigned NULL,
    based_on bigint unsigned NULL,
    operation enum('draft','publish','restore') NOT NULL,
    settings json NOT NULL,
    media_refs json NOT NULL,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (based_on) REFERENCES portal_appearance_versions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE portal_installation (
    id tinyint unsigned PRIMARY KEY,
    profile_key varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    appearance_version bigint unsigned NULL,
    appearance_draft bigint unsigned NULL,
    maintenance_message varchar(500) NULL,
    maintenance_ends_at datetime(6) NULL,
    maintenance_enabled boolean NOT NULL DEFAULT false,
    CHECK (id = 1),
    FOREIGN KEY (appearance_version) REFERENCES portal_appearance_versions(id) ON DELETE RESTRICT,
    FOREIGN KEY (appearance_draft) REFERENCES portal_appearance_versions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE portal_media (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    previous_id bigint unsigned NULL,
    uploaded_by bigint unsigned NULL,
    kind enum('logo','favicon','hero','category','location','banner','image') NOT NULL,
    label varchar(120) NOT NULL,
    alt_text varchar(160) NOT NULL,
    licence varchar(250) NOT NULL,
    file_key char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    width int unsigned NOT NULL,
    height int unsigned NOT NULL,
    bytes int unsigned NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at datetime(6) NOT NULL,
    removed_at datetime(6) NULL,
    INDEX portal_media_kind (kind, removed_at, id DESC),
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (previous_id) REFERENCES portal_media(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE admin_operations (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    source_type varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    source_key char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    assignee_id bigint unsigned NULL,
    stage enum('open','working','waiting','done') NOT NULL,
    priority enum('normal','high','urgent') NOT NULL,
    due_at datetime(6) NULL,
    updated_at datetime(6) NOT NULL,
    UNIQUE KEY admin_operations_source (source_type, source_key),
    INDEX admin_operations_assignee (assignee_id, stage, due_at, id),
    FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE admin_cron_runs (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    started_at datetime(6) NOT NULL,
    finished_at datetime(6) NULL,
    status enum('running','success','failed') NOT NULL,
    php_version varchar(24) CHARACTER SET ascii NOT NULL,
    INDEX admin_cron_status (status, finished_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE admin_dashboard_totals (
    surface enum('listings','companies','requests') PRIMARY KEY,
    ceiling bigint unsigned NULL,
    cursor_id bigint unsigned NOT NULL DEFAULT 0,
    pending_count bigint unsigned NOT NULL DEFAULT 0,
    pending_expiring bigint unsigned NOT NULL DEFAULT 0,
    public_count bigint unsigned NULL,
    expiring_count bigint unsigned NULL,
    measured_at datetime(6) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE admin_backup_records (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    actor_id bigint unsigned NULL,
    scope enum('database','files','full') NOT NULL,
    backup_at datetime(6) NOT NULL,
    declared_bytes bigint unsigned NOT NULL,
    sha256 char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    checked_at datetime(6) NOT NULL,
    UNIQUE KEY admin_backup_fingerprint (scope,sha256),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE users ADD INDEX admin_users_created (created_at,id), ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE listings ADD INDEX admin_listings_published (published_at,category_id,id),
    ADD INDEX admin_listings_title (title,id), ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE company_sites ADD INDEX admin_companies_published (published_at,id),
    ADD INDEX admin_companies_name (name,id), ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE service_requests ADD INDEX admin_requests_published (published_at,id), ALGORITHM=INPLACE, LOCK=NONE;

ALTER TABLE ad_campaigns ADD INDEX admin_campaign_dates (state,ends_at,starts_at,id), ALGORITHM=INPLACE, LOCK=NONE;
