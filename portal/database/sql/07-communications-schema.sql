CREATE TABLE communication_settings (
    id tinyint unsigned PRIMARY KEY,
    settings json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_threads (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    listing_id bigint unsigned NOT NULL,
    initiator_id bigint unsigned NOT NULL,
    owner_id bigint unsigned NOT NULL,
    company_id bigint unsigned NULL,
    listing_title varchar(180) NOT NULL,
    last_position int unsigned NOT NULL DEFAULT 0,
    created_at datetime(6) NOT NULL,
    activity_at datetime(6) NOT NULL,
    first_reply_seconds int unsigned NULL,
    retiring_at datetime(6) NULL,
    UNIQUE KEY message_thread_offer_pair (listing_id,initiator_id,owner_id),
    INDEX message_thread_starts (initiator_id,created_at),
    INDEX message_thread_company_stats (owner_id,created_at,listing_id),
    INDEX message_thread_retention (retiring_at,activity_at,id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (initiator_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_profiles(user_id) ON DELETE SET NULL,
    CHECK (initiator_id <> owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_members (
    thread_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    activity_at datetime(6) NOT NULL,
    archived_at datetime(6) NULL,
    muted boolean NOT NULL DEFAULT false,
    important boolean NOT NULL DEFAULT false,
    manual_unread boolean NOT NULL DEFAULT false,
    read_position int unsigned NOT NULL DEFAULT 0,
    unread_count int unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (thread_id,user_id),
    INDEX message_inbox (user_id,archived_at,activity_at DESC,thread_id DESC),
    INDEX message_inbox_important (user_id,important,archived_at,activity_at DESC,thread_id DESC),
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE messages (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    thread_id bigint unsigned NOT NULL,
    position int unsigned NOT NULL,
    sender_id bigint unsigned NOT NULL,
    client_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    body_hash char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    body varchar(3000) NOT NULL,
    reply_position int unsigned NULL,
    flagged boolean NOT NULL DEFAULT false,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY message_position (thread_id,position),
    UNIQUE KEY message_idempotency (thread_id,sender_id,client_key),
    INDEX message_unread_range (thread_id,sender_id,position),
    INDEX message_send_rate (sender_id,created_at,id),
    INDEX message_recent_stats (created_at,id),
    INDEX message_repetition (sender_id,body_hash,created_at,thread_id),
    FULLTEXT INDEX message_body_search (body),
    FOREIGN KEY (thread_id,sender_id) REFERENCES message_members(thread_id,user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_attachments (
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    thread_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    message_id bigint unsigned NULL,
    upload_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    file_key char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    bytes int unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY message_upload_idempotency (thread_id,user_id,upload_key),
    INDEX message_upload_quota (user_id,bytes),
    INDEX message_file_orphan (file_key),
    INDEX message_pending_files (message_id,created_at,public_id),
    FOREIGN KEY (thread_id,user_id) REFERENCES message_members(thread_id,user_id) ON DELETE CASCADE,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_blocks (
    user_id bigint unsigned NOT NULL,
    peer_id bigint unsigned NOT NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (user_id,peer_id),
    INDEX message_block_peer (peer_id,user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (peer_id) REFERENCES users(id) ON DELETE CASCADE,
    CHECK (user_id <> peer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_reports (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    thread_id bigint unsigned NULL,
    reporter_id bigint unsigned NOT NULL,
    peer_id bigint unsigned NOT NULL,
    surface ENUM('message','thread','user') NOT NULL,
    position int unsigned NOT NULL DEFAULT 0,
    evidence_through int unsigned NOT NULL,
    reason ENUM('fraud','spam','harassment','content') NOT NULL,
    note varchar(600) NULL,
    state ENUM('open','dismissed','confirmed') NOT NULL DEFAULT 'open',
    resolution varchar(600) NULL,
    moderator_id bigint unsigned NULL,
    resolved_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY message_report_once (thread_id,reporter_id,surface,position),
    INDEX message_report_queue (state,id),
    INDEX message_report_preserve (thread_id,state,resolved_at),
    INDEX message_report_retention (resolved_at,id),
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE SET NULL,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (peer_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (moderator_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE message_templates (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    user_id bigint unsigned NOT NULL,
    name varchar(60) NOT NULL,
    body varchar(1000) NOT NULL,
    UNIQUE KEY message_template_name (user_id,name),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE notification_preferences (
    user_id bigint unsigned NOT NULL,
    topic varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    in_app boolean NOT NULL,
    email ENUM('instant','daily','weekly','off') NOT NULL,
    PRIMARY KEY (user_id,topic),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE notification_deliveries (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    user_id bigint unsigned NOT NULL,
    state ENUM('queued','sending','sent','failed','uncertain','skipped') NOT NULL DEFAULT 'queued',
    attempts tinyint unsigned NOT NULL DEFAULT 0,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX notification_delivery_status (state,updated_at,id),
    INDEX notification_delivery_throttle (user_id,created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE notifications (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    user_id bigint unsigned NOT NULL,
    type varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    event_key varchar(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    reference varchar(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
    event_position bigint unsigned NOT NULL DEFAULT 0,
    label varchar(180) NULL,
    in_app boolean NOT NULL,
    read_at datetime(6) NULL,
    archived_at datetime(6) NULL,
    delivery_id bigint unsigned NULL,
    mail_due_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY notification_event (user_id,event_key),
    INDEX notification_center (user_id,in_app,archived_at,id DESC),
    INDEX notification_badge (user_id,in_app,archived_at,read_at),
    INDEX notification_thread_reads (user_id,type,reference,read_at,event_position),
    INDEX notification_dispatch (delivery_id,mail_due_at,id),
    INDEX notification_retention (created_at,id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (delivery_id) REFERENCES notification_deliveries(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE portal_announcements (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    kind ENUM('technical','security','maintenance','notice') NOT NULL,
    title varchar(140) NOT NULL,
    body varchar(1600) NOT NULL,
    audience ENUM('user','verified','company','private') NOT NULL,
    target_id bigint unsigned NULL,
    author_id bigint unsigned NOT NULL,
    state ENUM('draft','active','finished','cancelled') NOT NULL DEFAULT 'draft',
    audience_ceiling bigint unsigned NOT NULL DEFAULT 0,
    audience_count int unsigned NOT NULL DEFAULT 0,
    last_user_id bigint unsigned NOT NULL DEFAULT 0,
    processed int unsigned NOT NULL DEFAULT 0,
    created_at datetime(6) NOT NULL,
    INDEX announcement_dispatch (state,id),
    FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE notification_templates (
    type varchar(40) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    heading varchar(100) NOT NULL,
    body varchar(700) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listing_favorites ADD INDEX favorite_listing_cursor (listing_id,user_id);

CREATE TABLE favorite_notice_batches (
    event_id bigint unsigned PRIMARY KEY,
    listing_id bigint unsigned NOT NULL,
    last_user_id bigint unsigned NOT NULL DEFAULT 0,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (event_id) REFERENCES listing_events(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
