CREATE TABLE adsense_settings (
    id tinyint unsigned PRIMARY KEY,
    mode enum('off','test','live') NOT NULL DEFAULT 'off',
    publisher char(20) CHARACTER SET ascii COLLATE ascii_bin NULL,
    fallback_order enum('house_first','adsense_first') NOT NULL DEFAULT 'house_first',
    cmp_id smallint unsigned NULL,
    cmp_path varchar(250) CHARACTER SET ascii NULL,
    retention_days smallint unsigned NOT NULL DEFAULT 90,
    CHECK (id = 1 AND retention_days BETWEEN 30 AND 365)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE adsense_placements (
    placement_id smallint unsigned PRIMARY KEY,
    enabled boolean NOT NULL DEFAULT false,
    unit varchar(20) CHARACTER SET ascii COLLATE ascii_bin NULL,
    FOREIGN KEY (placement_id) REFERENCES ad_placements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE adsense_routes (
    route varchar(48) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    enabled boolean NOT NULL DEFAULT false
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE adsense_categories (
    category_id bigint unsigned PRIMARY KEY,
    allowed boolean NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE adsense_reviews (
    resource_type enum('listing','company','job') NOT NULL,
    resource_id bigint unsigned NOT NULL,
    revision char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    approved boolean NOT NULL,
    updated_at datetime NOT NULL,
    PRIMARY KEY (resource_type,resource_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE adsense_daily (
    publisher char(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    day date NOT NULL,
    currency char(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    impressions bigint unsigned NOT NULL,
    clicks bigint unsigned NOT NULL,
    earnings_micros bigint NOT NULL,
    source enum('api','csv') NOT NULL,
    imported_at datetime NOT NULL,
    PRIMARY KEY (publisher,day,currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE ad_daily_archive (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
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
    UNIQUE KEY ad_archive_dimension (campaign_id,day,placement_id,creative_id,category_id,location_id,device)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE ad_rollup_state ADD COLUMN archive_cursor bigint unsigned NULL;

ALTER TABLE ad_daily MODIFY units bigint NOT NULL DEFAULT 0, MODIFY cost_milli_grosze bigint NOT NULL DEFAULT 0;

ALTER TABLE ad_campaigns ADD INDEX ad_campaign_source (model,id);

ALTER TABLE ad_events ADD INDEX ad_archive_candidates (campaign_id,processed,day,id);
