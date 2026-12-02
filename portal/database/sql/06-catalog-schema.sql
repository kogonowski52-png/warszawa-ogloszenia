ALTER TABLE categories
    ADD reference_key varchar(100) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    ADD sort_order int unsigned NOT NULL DEFAULT 500,
    ADD icon varchar(24) NOT NULL DEFAULT 'grid',
    ADD image_key char(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD description varchar(1500) NULL,
    ADD seo_title varchar(160) NULL,
    ADD seo_description varchar(250) NULL,
    ADD seo_indexable boolean NOT NULL DEFAULT true,
    ADD ad_policy ENUM('allowed','restricted','disabled') NOT NULL DEFAULT 'allowed',
    ADD landing_sections json NULL,
    ADD archived_at datetime(6) NULL,
    ADD INDEX categories_navigation (is_active,parent_id,sort_order,id);

ALTER TABLE locations
    MODIFY kind ENUM('city','district','town','region','county','municipality','village','area') NOT NULL,
    ADD reference_key varchar(100) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
    ADD sort_order int unsigned NOT NULL DEFAULT 500,
    ADD popular boolean NOT NULL DEFAULT false,
    ADD reference_latitude decimal(8,5) NULL,
    ADD reference_longitude decimal(8,5) NULL,
    ADD geometry json NULL,
    ADD registry_id varchar(24) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD source varchar(120) NULL,
    ADD aliases json NULL,
    ADD postal_codes json NULL,
    ADD seo_title varchar(160) NULL,
    ADD seo_description varchar(250) NULL,
    ADD seo_indexable boolean NOT NULL DEFAULT true,
    ADD archived_at datetime(6) NULL,
    ADD INDEX locations_reference_box (reference_latitude,reference_longitude,id),
    ADD INDEX locations_navigation (is_active,parent_id,sort_order,id),
    ADD CONSTRAINT locations_reference_pair CHECK ((reference_latitude IS NULL AND reference_longitude IS NULL) OR
        (reference_latitude IS NOT NULL AND reference_longitude IS NOT NULL AND reference_latitude BETWEEN -90 AND 90 AND reference_longitude BETWEEN -180 AND 180));

ALTER TABLE listings
    ADD catalog_index_revision bigint unsigned NOT NULL DEFAULT 0,
    ADD INDEX listings_catalog_projection (catalog_index_revision,catalog_active,visibility,id),
    ADD INDEX listings_search_category_date (category_id,catalog_active,visibility,published_at,id,expires_at,location_id,owner_id),
    ADD INDEX listings_search_location_category (location_id,catalog_active,visibility,category_id,published_at,expires_at,owner_id,id);

CREATE TABLE catalog_settings (
    id tinyint unsigned PRIMARY KEY,
    revision bigint unsigned NOT NULL DEFAULT 1,
    radii json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_redirects (
    surface ENUM('category','location') NOT NULL,
    slug varchar(100) NOT NULL,
    destination_id bigint unsigned NOT NULL,
    PRIMARY KEY (surface,slug),
    INDEX catalog_redirect_destination (surface,destination_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE category_connections (
    category_id bigint unsigned NOT NULL,
    related_id bigint unsigned NOT NULL,
    PRIMARY KEY (category_id,related_id),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (related_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_dictionaries (
    dictionary_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    name varchar(100) NOT NULL,
    source varchar(250) NOT NULL,
    parent_dictionary varchar(48) CHARACTER SET ascii COLLATE ascii_bin NULL,
    FOREIGN KEY (parent_dictionary) REFERENCES catalog_dictionaries(dictionary_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_dictionary_entries (
    dictionary_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    entry_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    parent_entry varchar(48) CHARACTER SET ascii COLLATE ascii_bin NULL,
    label varchar(120) NOT NULL,
    search_label varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    is_active boolean NOT NULL DEFAULT true,
    sort_order int unsigned NOT NULL DEFAULT 500,
    PRIMARY KEY (dictionary_key,entry_key),
    INDEX dictionary_suggest (search_label,dictionary_key,is_active),
    FOREIGN KEY (dictionary_key) REFERENCES catalog_dictionaries(dictionary_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_attributes (
    attribute_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    name varchar(100) NOT NULL,
    definition json NOT NULL,
    dictionary_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NULL,
    version int unsigned NOT NULL DEFAULT 1,
    archived_at datetime(6) NULL,
    FOREIGN KEY (dictionary_key) REFERENCES catalog_dictionaries(dictionary_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_attribute_versions (
    attribute_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version int unsigned NOT NULL,
    snapshot json NOT NULL,
    created_at datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (attribute_key,version),
    FOREIGN KEY (attribute_key) REFERENCES catalog_attributes(attribute_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_category_attributes (
    category_id bigint unsigned NOT NULL,
    attribute_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    inherit boolean NOT NULL DEFAULT true,
    sort_order int unsigned NOT NULL DEFAULT 500,
    PRIMARY KEY (category_id,attribute_key),
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (attribute_key) REFERENCES catalog_attributes(attribute_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE catalog_vocabulary (
    surface ENUM('category','location','editorial') NOT NULL,
    entity_id bigint unsigned NOT NULL,
    prefix varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    label varchar(120) NOT NULL,
    PRIMARY KEY (surface,prefix,entity_id),
    INDEX catalog_vocabulary_prefix (prefix,surface,entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE search_synonyms (
    phrase varchar(80) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    equivalents json NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_search_documents (
    listing_id bigint unsigned PRIMARY KEY,
    headline varchar(220) NOT NULL,
    searchable text NOT NULL,
    revision bigint unsigned NOT NULL,
    FULLTEXT INDEX listing_search_text (headline,searchable),
    INDEX listing_search_heading (headline),
    INDEX listing_search_revision (revision,listing_id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE listing_search_values (
    listing_id bigint unsigned NOT NULL,
    attribute_key varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    item_no tinyint unsigned NOT NULL,
    exact_value varchar(160) NULL,
    value_min decimal(16,4) NULL,
    value_max decimal(16,4) NULL,
    unit_key varchar(24) CHARACTER SET ascii COLLATE ascii_bin NULL,
    PRIMARY KEY (listing_id,attribute_key,item_no),
    INDEX search_value_exact (attribute_key,exact_value,listing_id),
    INDEX search_value_range (attribute_key,value_min,value_max,listing_id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE saved_searches (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    user_id bigint unsigned NOT NULL,
    name varchar(80) NOT NULL,
    criteria json NOT NULL,
    frequency ENUM('off','daily','weekly') NOT NULL DEFAULT 'off',
    publication_cursor bigint unsigned NOT NULL DEFAULT 0,
    last_alert_at datetime(6) NULL,
    next_check_at datetime(6) NULL,
    created_at datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    INDEX saved_search_owner (user_id,id),
    INDEX saved_search_due (next_check_at,id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE search_daily_metrics (
    day date NOT NULL,
    dimension ENUM('all','query','category','location','filter','click','suggestion') NOT NULL,
    metric_key varchar(120) NOT NULL,
    searches bigint unsigned NOT NULL DEFAULT 0,
    empty_results bigint unsigned NOT NULL DEFAULT 0,
    elapsed_ms bigint unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (day,dimension,metric_key),
    INDEX search_report_dimension (dimension,day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
