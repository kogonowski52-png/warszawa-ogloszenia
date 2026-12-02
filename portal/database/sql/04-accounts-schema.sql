ALTER TABLE users
    MODIFY password varchar(255) NULL,
    ADD public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD account_type ENUM('private','company') NOT NULL DEFAULT 'private',
    ADD status ENUM('active','suspended','blocked','closed') NOT NULL DEFAULT 'active',
    ADD auth_version bigint unsigned NOT NULL DEFAULT 1,
    ADD two_factor_secret text NULL,
    ADD two_factor_last_step bigint unsigned NOT NULL DEFAULT 0,
    ADD anonymized_at datetime(6) NULL,
    ADD INDEX users_status_type_id (status, account_type, id),
    ADD INDEX users_name_id (name, id);

UPDATE users SET public_id = CONCAT('0', UPPER(HEX(RANDOM_BYTES(12))), '0') WHERE public_id IS NULL;

ALTER TABLE users
    MODIFY public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    ADD UNIQUE KEY users_public_id_unique (public_id);

CREATE TABLE user_profiles (
    user_id bigint unsigned PRIMARY KEY,
    location_id bigint unsigned NULL,
    phone varchar(20) NULL,
    bio varchar(800) NULL,
    avatar_key char(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    is_public boolean NOT NULL DEFAULT FALSE,
    show_location boolean NOT NULL DEFAULT FALSE,
    email_activity boolean NOT NULL DEFAULT TRUE,
    email_messages boolean NOT NULL DEFAULT TRUE,
    CONSTRAINT user_profiles_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT user_profiles_location_fk FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_profiles (
    user_id bigint unsigned PRIMARY KEY,
    name varchar(160) NOT NULL,
    nip char(10) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    regon varchar(14) NULL,
    address varchar(160) NOT NULL,
    postal_code char(6) NOT NULL,
    city varchar(100) NOT NULL,
    contact_name varchar(120) NOT NULL,
    contact_email varchar(254) NOT NULL,
    contact_phone varchar(20) NULL,
    logo_key char(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
    CONSTRAINT company_profiles_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE oauth_identities (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    user_id bigint unsigned NOT NULL,
    provider varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject varchar(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    connected_at datetime(6) NOT NULL,
    UNIQUE KEY oauth_provider_subject (provider, subject),
    UNIQUE KEY oauth_user_provider (user_id, provider),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE sessions (
    id varchar(255) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id bigint unsigned NULL,
    ip_address varchar(45) NULL,
    user_agent varchar(80) NULL,
    payload longtext NOT NULL,
    last_activity int unsigned NOT NULL,
    INDEX sessions_user_activity (user_id, last_activity),
    INDEX sessions_activity (last_activity),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE account_tokens (
    user_id bigint unsigned NOT NULL,
    purpose varchar(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    private_value text NULL,
    expires_at datetime(6) NOT NULL,
    PRIMARY KEY (user_id, purpose),
    INDEX account_tokens_expiry (expires_at),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE recovery_codes (
    user_id bigint unsigned NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (user_id, digest),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE user_consents (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    user_id bigint unsigned NOT NULL,
    kind varchar(32) NOT NULL,
    document_version varchar(100) NOT NULL,
    granted boolean NOT NULL,
    occurred_at datetime(6) NOT NULL,
    INDEX user_consents_history (user_id, kind, id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE account_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    actor_id bigint unsigned NULL,
    subject_id bigint unsigned NULL,
    kind varchar(64) NOT NULL,
    details json NULL,
    occurred_at datetime(6) NOT NULL,
    INDEX account_events_subject (subject_id, id),
    INDEX account_events_actor (actor_id, id),
    INDEX account_events_retention (occurred_at),
    FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (subject_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE account_closures (
    user_id bigint unsigned PRIMARY KEY,
    requested_at datetime(6) NOT NULL,
    anonymized_at datetime(6) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE permission_user (
    permission_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    PRIMARY KEY (user_id, permission_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE identity_installations (
    id tinyint unsigned PRIMARY KEY,
    completed_at datetime(6) NULL,
    user_id bigint unsigned NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
