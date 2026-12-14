CREATE TABLE guest_publication_owners (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    email_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    email_cipher text NULL,
    email_verified_at datetime(6) NULL,
    claimed_user_id bigint unsigned NULL,
    claimed_at datetime(6) NULL,
    active_email_digest char(64) CHARACTER SET ascii COLLATE ascii_bin GENERATED ALWAYS AS (IF(claimed_at IS NULL,email_digest,NULL)) STORED UNIQUE,
    access_version int unsigned NOT NULL DEFAULT 1,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    INDEX guest_owner_claims (claimed_user_id,id),
    INDEX guest_owner_email_history (email_digest,id),
    INDEX guest_owner_retention (email_verified_at,updated_at,id),
    FOREIGN KEY (claimed_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK ((claimed_user_id IS NULL) = (claimed_at IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE listings
    MODIFY owner_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD guest_verified_at datetime(6) NULL,
    ADD guest_terms_version varchar(40) CHARACTER SET ascii NULL,
    ADD guest_contact_name varchar(80) NULL,
    ADD guest_content_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD guest_pending_at datetime(6) GENERATED ALWAYS AS (IF(guest_owner_id IS NOT NULL AND guest_verified_at IS NULL AND status='draft',updated_at,NULL)) VIRTUAL,
    ADD UNIQUE KEY listings_guest_creation (guest_owner_id,creation_key),
    ADD INDEX listings_guest_status (guest_owner_id,status,id DESC),
    ADD INDEX listings_guest_cleanup (guest_pending_at,id),
    ADD INDEX listings_guest_dedupe (guest_owner_id,guest_content_digest,id),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT listings_publication_owner CHECK ((owner_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE service_requests
    DROP CHECK service_requests_chk_1,
    ADD guest_owner_id bigint unsigned NULL,
    ADD guest_origin_id bigint unsigned NULL,
    ADD guest_verified_at datetime(6) NULL,
    ADD guest_terms_version varchar(40) CHARACTER SET ascii NULL,
    ADD guest_pending_at datetime(6) GENERATED ALWAYS AS (IF(guest_owner_id IS NOT NULL AND guest_verified_at IS NULL AND state='draft',updated_at,NULL)) VIRTUAL,
    ADD INDEX request_verified_guest (guest_owner_id,state,id DESC),
    ADD INDEX request_guest_quota (guest_owner_id,published_at,id),
    ADD INDEX request_guest_origin (guest_origin_id,published_at,id),
    ADD INDEX request_guest_cleanup (guest_pending_at,id),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (guest_origin_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT request_publication_owner CHECK (
        (owner_id IS NOT NULL AND guest_owner_id IS NULL AND guest_digest IS NULL)
        OR (owner_id IS NULL AND guest_owner_id IS NOT NULL AND guest_digest IS NULL)
        OR (owner_id IS NULL AND guest_owner_id IS NULL AND guest_digest IS NOT NULL AND state='draft')
    );

ALTER TABLE listing_publication_grants
    MODIFY user_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD INDEX listing_grants_guest (listing_id,guest_owner_id,consumed_at,expires_at),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT listing_grant_owner CHECK ((user_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE listing_publications
    MODIFY user_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD INDEX listing_publications_guest (guest_owner_id,policy_category_id,created_at),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT listing_cycle_owner CHECK ((user_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE request_revisions
    MODIFY author_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT request_revision_owner CHECK ((author_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE request_awards
    MODIFY customer_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT request_award_owner CHECK ((customer_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE request_reports
    MODIFY reporter_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD INDEX request_reports_guest (request_id,guest_owner_id,kind,id),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT request_report_owner CHECK ((reporter_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE finance_orders
    MODIFY user_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD UNIQUE KEY finance_guest_checkout (guest_owner_id,checkout_key),
    ADD INDEX finance_orders_guest (guest_owner_id,mode,id DESC),
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT finance_order_buyer CHECK ((user_id IS NULL) <> (guest_owner_id IS NULL)),
    ADD CONSTRAINT finance_guest_order_scope CHECK (guest_owner_id IS NULL OR (company_id IS NULL AND mode <> 'LIVE'));

ALTER TABLE finance_refunds
    MODIFY request_by bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT finance_refund_requester CHECK ((request_by IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE finance_claims
    MODIFY actor_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT finance_claim_requester CHECK ((actor_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE finance_claim_messages
    MODIFY actor_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT finance_claim_message_actor CHECK ((actor_id IS NULL) <> (guest_owner_id IS NULL));

ALTER TABLE mon_promotions
    MODIFY authority_id bigint unsigned NULL,
    ADD guest_owner_id bigint unsigned NULL,
    ADD FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    ADD CONSTRAINT mon_promotion_buyer CHECK ((authority_id IS NULL) <> (guest_owner_id IS NULL)),
    ADD CONSTRAINT mon_guest_promotion_scope CHECK (guest_owner_id IS NULL OR listing_id IS NOT NULL);

CREATE TABLE guest_publication_settings (
    id tinyint unsigned PRIMARY KEY,
    options json NOT NULL,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO guest_publication_settings (id,options) VALUES (1,JSON_OBJECT());

CREATE TABLE guest_publication_tokens (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    guest_owner_id bigint unsigned NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    purpose enum('verify','manage','recover','claim','contact') NOT NULL,
    scope varchar(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    claim_user_id bigint unsigned NULL,
    access_version int unsigned NOT NULL,
    expires_at datetime(6) NOT NULL,
    closed_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    INDEX guest_token_scope (guest_owner_id,purpose,scope,closed_at,id),
    INDEX guest_token_rate (guest_owner_id,created_at,id),
    INDEX guest_token_expiry (expires_at,id),
    FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    FOREIGN KEY (claim_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK ((purpose='claim') = (claim_user_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE guest_publication_audit (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    guest_owner_id bigint unsigned NOT NULL,
    user_id bigint unsigned NULL,
    action varchar(32) CHARACTER SET ascii NOT NULL,
    scope varchar(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at datetime(6) NOT NULL,
    INDEX guest_audit_history (guest_owner_id,id DESC),
    INDEX guest_audit_action (action,created_at,id),
    INDEX guest_audit_retention (created_at,id),
    FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE guest_publication_threads (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    listing_id bigint unsigned NULL,
    request_id bigint unsigned NULL,
    company_id bigint unsigned NULL,
    company_owner_id bigint unsigned NULL,
    guest_owner_id bigint unsigned NOT NULL,
    sender_guest_id bigint unsigned NULL,
    pending_cipher text NULL,
    opened_at datetime(6) NULL,
    reported_at datetime(6) NULL,
    reported_by enum('publisher','peer') NULL,
    reviewed_at datetime(6) NULL,
    state enum('pending','open','blocked','closed') NOT NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    UNIQUE KEY guest_listing_thread (listing_id,sender_guest_id),
    UNIQUE KEY guest_request_thread (request_id,company_id,company_owner_id),
    INDEX guest_thread_publisher (guest_owner_id,opened_at,id DESC),
    INDEX guest_thread_sender (sender_guest_id,opened_at,id DESC),
    INDEX guest_thread_retention (state,updated_at,id),
    INDEX guest_thread_reports (reviewed_at,reported_at,id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT,
    FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_id) REFERENCES company_sites(id) ON DELETE RESTRICT,
    FOREIGN KEY (company_owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (guest_owner_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    FOREIGN KEY (sender_guest_id) REFERENCES guest_publication_owners(id) ON DELETE RESTRICT,
    CHECK (
        (listing_id IS NOT NULL AND sender_guest_id IS NOT NULL AND company_id IS NULL AND company_owner_id IS NULL AND request_id IS NULL)
        OR (listing_id IS NULL AND sender_guest_id IS NULL AND company_id IS NOT NULL AND company_owner_id IS NOT NULL AND request_id IS NOT NULL)
    ),
    CHECK (sender_guest_id IS NULL OR guest_owner_id <> sender_guest_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE guest_publication_messages (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    thread_id bigint unsigned NOT NULL,
    side enum('publisher','peer') NOT NULL,
    send_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    body_cipher text NOT NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY guest_message_once (thread_id,side,send_key),
    INDEX guest_message_read (thread_id,id),
    FOREIGN KEY (thread_id) REFERENCES guest_publication_threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
