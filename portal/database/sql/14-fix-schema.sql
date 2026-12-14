CREATE TABLE support_tickets (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    owner_id bigint unsigned NULL,
    guest_email text NULL,
    guest_email_key char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    verified_at datetime(6) NULL,
    subject varchar(140) NOT NULL,
    category varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    priority enum('normal','high','urgent') NOT NULL DEFAULT 'normal',
    assignee_id bigint unsigned NULL,
    due_at datetime(6) NULL,
    related_type varchar(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    related_key char(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
    token_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    token_expires_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX support_state (state, id DESC),
    INDEX support_owner (owner_id, id DESC),
    INDEX support_assignee (assignee_id, state, id DESC),
    INDEX support_guest_cleanup (verified_at, created_at, id),
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE support_posts (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    ticket_id bigint unsigned NOT NULL,
    author_id bigint unsigned NULL,
    kind enum('customer','reply','note') NOT NULL,
    body text NOT NULL,
    image_key char(32) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    image_bytes int unsigned NULL,
    created_at datetime(6) NOT NULL,
    INDEX support_thread (ticket_id, id DESC),
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE support_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    ticket_id bigint unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    operation varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    previous_state varchar(24) CHARACTER SET ascii COLLATE ascii_bin NULL,
    state varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    details json NOT NULL,
    occurred_at datetime(6) NOT NULL,
    INDEX support_history (ticket_id, id DESC),
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE abuse_windows (
    signal_kind varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    bucket char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_started_at datetime NOT NULL,
    hits int unsigned NOT NULL,
    PRIMARY KEY (signal_kind, bucket, window_started_at),
    INDEX abuse_window_expiry (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE registration_cases (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    subject_id bigint unsigned NULL,
    signal_kind varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    risk enum('review','elevated') NOT NULL,
    state enum('open','checking','held','released','dismissed') NOT NULL,
    hits int unsigned NOT NULL,
    group_key char(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    hold_until datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX registration_inbox (state, id DESC),
    INDEX registration_subject (subject_id, state, hold_until),
    INDEX registration_retention (updated_at, id),
    FOREIGN KEY (subject_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE queue_history (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    correlation char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    job_id bigint unsigned NULL,
    job_type varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    queue_name varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state enum('pending','running','completed','failed','cancelled','retried') NOT NULL,
    attempts tinyint unsigned NOT NULL DEFAULT 0,
    started_at datetime(6) NULL,
    finished_at datetime(6) NULL,
    duration_ms int unsigned NULL,
    result varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX queue_history_state (state, id DESC),
    INDEX queue_history_type (job_type, id DESC),
    INDEX queue_history_retention (updated_at,id),
    INDEX queue_history_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE queue_history_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    history_id bigint unsigned NOT NULL,
    state enum('pending','running','completed','failed','cancelled','retried') NOT NULL,
    attempts tinyint unsigned NOT NULL,
    result varchar(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    occurred_at datetime(6) NOT NULL,
    INDEX queue_history_timeline (history_id,id),
    FOREIGN KEY (history_id) REFERENCES queue_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE queue_history_days (
    day date NOT NULL,
    job_type varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    state enum('pending','running','completed','failed','cancelled','retried') NOT NULL,
    events bigint unsigned NOT NULL,
    duration_ms bigint unsigned NOT NULL,
    PRIMARY KEY (day,job_type,state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_admin_controls (
    listing_id bigint unsigned PRIMARY KEY,
    state enum('suspended','hidden','archived','review','cleared') NOT NULL,
    resume_status enum('published','reserved') NULL,
    review_required boolean NOT NULL DEFAULT false,
    reason varchar(500) NOT NULL,
    changed_by bigint unsigned NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_admin_batches (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    actor_id bigint unsigned NOT NULL,
    auth_version int unsigned NOT NULL,
    destination_id bigint unsigned NOT NULL,
    field_map json NOT NULL,
    reason varchar(500) NOT NULL,
    created_at datetime(6) NOT NULL,
    expires_at datetime(6) NOT NULL,
    confirmed_at datetime(6) NULL,
    finished_at datetime(6) NULL,
    INDEX listing_admin_expiry (expires_at, id),
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (destination_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_admin_batch_rows (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    batch_id bigint unsigned NOT NULL,
    listing_key char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    status enum('pending','success','skipped','failed') NOT NULL,
    result varchar(500) NOT NULL,
    UNIQUE KEY listing_admin_batch_row (batch_id, listing_key),
    INDEX listing_admin_batch_pending (batch_id, status, id),
    FOREIGN KEY (batch_id) REFERENCES listing_admin_batches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE admin_audit_events ADD INDEX admin_audit_date (occurred_at DESC,id DESC);

CREATE TABLE listing_admin_quota_moves (
    listing_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    policy_category_id bigint unsigned NOT NULL,
    expires_at datetime(6) NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (listing_id,policy_category_id,expires_at),
    INDEX listing_admin_move_quota (user_id,policy_category_id,created_at),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (policy_category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listing_events ADD INDEX listing_audit_date (created_at DESC,id DESC);
ALTER TABLE request_events ADD INDEX request_audit_date (created_at DESC,id DESC);
ALTER TABLE finance_audit ADD INDEX finance_audit_date (created_at DESC,id DESC);
ALTER TABLE ad_audit ADD INDEX ad_audit_date (created_at DESC,id DESC);
ALTER TABLE mon_audit ADD INDEX mon_audit_date (created_at DESC,id DESC);
ALTER TABLE company_review_history ADD INDEX company_review_audit_date (created_at DESC,id DESC);
