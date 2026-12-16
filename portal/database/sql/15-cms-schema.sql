ALTER TABLE listing_publications
    ADD INDEX listing_cycles_guest_time (guest_owner_id,created_at),
    ADD INDEX listing_cycles_account_time (user_id,created_at);

ALTER TABLE service_requests ADD INDEX requests_account_time (owner_id,published_at,id);

ALTER TABLE portal_media
    ADD caption varchar(240) NOT NULL DEFAULT '',
    ADD credit varchar(150) NOT NULL DEFAULT '',
    ADD source_url varchar(500) NULL,
    ADD acquired_on date NULL;

CREATE TABLE cms_settings (
    id tinyint unsigned PRIMARY KEY,
    options json NOT NULL,
    CHECK (id=1)
);

INSERT INTO cms_settings VALUES (1,'{"comments":false,"newsletter":true,"api":false,"import":false,"legal":false}');

ALTER TABLE adsense_reviews MODIFY resource_type enum('listing','company','job','cms') NOT NULL;
INSERT IGNORE INTO adsense_routes (route,enabled) VALUES ('cms.show',false);
INSERT IGNORE INTO adsense_placements (placement_id,enabled)
SELECT id,false FROM ad_placements WHERE surface='cms';

CREATE TABLE cms_categories (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    parent_id bigint unsigned NULL,
    catalog_category_id bigint unsigned NULL,
    media_id bigint unsigned NULL,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    label varchar(120) NOT NULL,
    description varchar(450) NOT NULL DEFAULT '',
    seo_title varchar(70) NOT NULL DEFAULT '',
    seo_description varchar(170) NOT NULL DEFAULT '',
    position smallint unsigned NOT NULL DEFAULT 10,
    visible boolean NOT NULL DEFAULT true,
    FOREIGN KEY (parent_id) REFERENCES cms_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (catalog_category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (media_id) REFERENCES portal_media(id) ON DELETE RESTRICT,
    INDEX cms_category_tree (parent_id,visible,position,id)
);

CREATE TABLE cms_tags (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    label varchar(80) NOT NULL
);

CREATE TABLE cms_authors (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    user_id bigint unsigned NULL UNIQUE,
    avatar_id bigint unsigned NULL,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    display_name varchar(120) NOT NULL,
    biography varchar(1600) NOT NULL DEFAULT '',
    specialty varchar(150) NOT NULL DEFAULT '',
    experience varchar(700) NOT NULL DEFAULT '',
    links json NOT NULL,
    visible boolean NOT NULL DEFAULT false,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (avatar_id) REFERENCES portal_media(id) ON DELETE RESTRICT
);

CREATE TABLE cms_entries (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    type varchar(25) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    owner_id bigint unsigned NOT NULL,
    editor_id bigint unsigned NULL,
    reviewed_by bigint unsigned NULL,
    legal_by bigint unsigned NULL,
    version int unsigned NOT NULL DEFAULT 0,
    draft_title varchar(160) NOT NULL,
    state varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'draft',
    priority tinyint unsigned NOT NULL DEFAULT 1,
    correction_at datetime(6) NULL,
    scheduled_at datetime(6) NULL,
    scheduled_version int unsigned NULL,
    published_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    updated_at datetime(6) NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (editor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (legal_by) REFERENCES users(id) ON DELETE RESTRICT,
    CHECK (state IN ('draft','review','changes','approved','scheduled','published','paused','archived')),
    CHECK (priority BETWEEN 1 AND 3),
    INDEX cms_entries_state (state,updated_at DESC,id DESC),
    INDEX cms_entries_owner (owner_id,updated_at DESC,id DESC),
    INDEX cms_entries_schedule (state,scheduled_at,id),
    INDEX cms_entries_correction (correction_at,id)
);

CREATE TABLE cms_versions (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    entry_id bigint unsigned NOT NULL,
    number int unsigned NOT NULL,
    actor_id bigint unsigned NULL,
    body json NOT NULL,
    reason varchar(250) NOT NULL DEFAULT '',
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY cms_version_number (entry_id,number)
);

CREATE TABLE cms_version_media (
    version_id bigint unsigned NOT NULL,
    media_id bigint unsigned NOT NULL,
    PRIMARY KEY (version_id,media_id),
    FOREIGN KEY (version_id) REFERENCES cms_versions(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES portal_media(id) ON DELETE RESTRICT,
    INDEX cms_media_usage (media_id,version_id)
);

CREATE TABLE cms_publications (
    entry_id bigint unsigned PRIMARY KEY,
    revision_id bigint unsigned NOT NULL UNIQUE,
    section varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    type varchar(25) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    author_id bigint unsigned NULL,
    cover_id bigint unsigned NULL,
    title varchar(160) NOT NULL,
    summary varchar(500) NOT NULL DEFAULT '',
    search_text text NOT NULL,
    content_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    featured boolean NOT NULL DEFAULT false,
    featured_until datetime(6) NULL,
    is_demo boolean NOT NULL DEFAULT false,
    is_indexable boolean NOT NULL DEFAULT true,
    ads_allowed boolean NOT NULL DEFAULT false,
    event_state varchar(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    event_starts datetime(6) NULL,
    event_ends datetime(6) NULL,
    first_published_at datetime(6) NOT NULL,
    updated_content_at datetime(6) NOT NULL,
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (revision_id) REFERENCES cms_versions(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES cms_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES cms_authors(id) ON DELETE RESTRICT,
    FOREIGN KEY (cover_id) REFERENCES portal_media(id) ON DELETE RESTRICT,
    UNIQUE KEY cms_public_slug (section,slug),
    INDEX cms_section_recent (section,first_published_at DESC,entry_id DESC),
    INDEX cms_type_recent (type,first_published_at DESC,entry_id DESC),
    INDEX cms_featured_recent (section,featured,first_published_at DESC,entry_id DESC),
    INDEX cms_category_recent (category_id,first_published_at DESC,entry_id DESC),
    INDEX cms_author_recent (author_id,first_published_at DESC,entry_id DESC),
    INDEX cms_local_recent (location_id,first_published_at DESC,entry_id DESC),
    INDEX cms_event_calendar (section,event_starts,entry_id),
    INDEX cms_public_sitemap (is_indexable,entry_id),
    FULLTEXT KEY cms_public_search (title,summary,search_text)
);

CREATE TABLE cms_publication_tags (
    tag_id bigint unsigned NOT NULL,
    entry_id bigint unsigned NOT NULL,
    PRIMARY KEY (tag_id,entry_id),
    FOREIGN KEY (tag_id) REFERENCES cms_tags(id) ON DELETE RESTRICT,
    FOREIGN KEY (entry_id) REFERENCES cms_publications(entry_id) ON DELETE CASCADE
);

CREATE TABLE cms_redirects (
    section varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    slug varchar(90) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    entry_id bigint unsigned NOT NULL,
    PRIMARY KEY (section,slug),
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE CASCADE
);

CREATE TABLE cms_events (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    entry_id bigint unsigned NULL,
    actor_id bigint unsigned NULL,
    version int unsigned NULL,
    action varchar(45) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    detail varchar(500) NOT NULL DEFAULT '',
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX cms_events_entry (entry_id,id DESC),
    INDEX cms_event_retention (created_at,id)
);

CREATE TABLE cms_legal_editions (
    document varchar(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version_label varchar(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    entry_id bigint unsigned NOT NULL,
    revision_id bigint unsigned NOT NULL UNIQUE,
    effective_at datetime(6) NOT NULL,
    approved_by bigint unsigned NOT NULL,
    approved_at datetime(6) NOT NULL,
    PRIMARY KEY (document,version_label),
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (revision_id) REFERENCES cms_versions(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX cms_legal_effective (document,effective_at DESC)
);

CREATE TABLE cms_sources (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    name varchar(120) NOT NULL,
    url varchar(500) NOT NULL,
    kind varchar(10) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'feed',
    licence varchar(250) NOT NULL,
    usage_rules varchar(700) NOT NULL,
    excerpt_allowed boolean NOT NULL DEFAULT false,
    active boolean NOT NULL DEFAULT false,
    frequency smallint unsigned NOT NULL DEFAULT 60,
    checked_at datetime(6) NULL,
    next_at datetime(6) NULL,
    last_error varchar(180) NULL,
    INDEX cms_source_due (active,next_at,id),
    CHECK (frequency BETWEEN 15 AND 1440)
);

CREATE TABLE cms_topics (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    source_id bigint unsigned NULL,
    external_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    title varchar(160) NOT NULL,
    source_url varchar(500) NULL,
    excerpt varchar(280) NOT NULL DEFAULT '',
    source_date datetime(6) NULL,
    entry_id bigint unsigned NULL,
    assigned_to bigint unsigned NULL,
    priority tinyint unsigned NOT NULL DEFAULT 1,
    correction_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    UNIQUE KEY cms_topic_source_item (source_id,external_digest),
    FOREIGN KEY (source_id) REFERENCES cms_sources(id) ON DELETE RESTRICT,
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX cms_topic_calendar (correction_at,id)
);

CREATE TABLE cms_tokens (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    owner_id bigint unsigned NOT NULL,
    label varchar(85) NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    scopes json NOT NULL,
    expires_at datetime(6) NOT NULL,
    revoked_at datetime(6) NULL,
    used_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE cms_api_actions (
    token_id bigint unsigned NOT NULL,
    request_key char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fingerprint char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    response json NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (token_id,request_key),
    FOREIGN KEY (token_id) REFERENCES cms_tokens(id) ON DELETE CASCADE,
    INDEX cms_api_expired (created_at)
);

CREATE TABLE cms_subscribers (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    email_digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    email_cipher text NOT NULL,
    purposes json NOT NULL,
    locations json NOT NULL,
    consent_version varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    requested_at datetime(6) NOT NULL,
    confirmed_at datetime(6) NULL,
    unsubscribed_at datetime(6) NULL,
    excluded_at datetime(6) NULL,
    access_version int unsigned NOT NULL DEFAULT 1,
    INDEX cms_subscriber_active (unsubscribed_at,excluded_at,confirmed_at,id)
);

CREATE TABLE cms_newsletter_links (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    subscriber_id bigint unsigned NOT NULL,
    digest char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    purpose varchar(15) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    access_version int unsigned NOT NULL,
    expires_at datetime(6) NOT NULL,
    used_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (subscriber_id) REFERENCES cms_subscribers(id) ON DELETE CASCADE,
    INDEX cms_newsletter_link_retention (expires_at,id),
    INDEX cms_newsletter_link_recent (subscriber_id,purpose,created_at)
);

CREATE TABLE cms_newsletter_consents (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    subscriber_id bigint unsigned NOT NULL,
    version_label varchar(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    action varchar(18) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    recorded_at datetime(6) NOT NULL,
    FOREIGN KEY (subscriber_id) REFERENCES cms_subscribers(id) ON DELETE CASCADE,
    INDEX cms_newsletter_consents_history (subscriber_id,id DESC)
);

CREATE TABLE cms_newsletters (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    created_by bigint unsigned NOT NULL,
    subject varchar(140) NOT NULL,
    body json NOT NULL,
    template varchar(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'digest',
    category_id bigint unsigned NULL,
    location_id bigint unsigned NULL,
    state varchar(18) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'draft',
    scheduled_at datetime(6) NULL,
    cursor_id bigint unsigned NOT NULL DEFAULT 0,
    max_subscriber_id bigint unsigned NULL,
    created_at datetime(6) NOT NULL,
    finished_at datetime(6) NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES cms_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE RESTRICT,
    INDEX cms_newsletter_due (state,scheduled_at,id)
);

CREATE TABLE cms_newsletter_deliveries (
    newsletter_id bigint unsigned NOT NULL,
    subscriber_id bigint unsigned NOT NULL,
    state varchar(18) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subscriber_version int unsigned NOT NULL,
    updated_at datetime(6) NOT NULL,
    PRIMARY KEY (newsletter_id,subscriber_id),
    FOREIGN KEY (newsletter_id) REFERENCES cms_newsletters(id) ON DELETE RESTRICT,
    FOREIGN KEY (subscriber_id) REFERENCES cms_subscribers(id) ON DELETE RESTRICT,
    INDEX cms_news_delivery_work (state,updated_at,newsletter_id,subscriber_id),
    INDEX cms_news_delivery_stats (newsletter_id,state)
);

CREATE TABLE cms_comments (
    id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
    public_id char(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    entry_id bigint unsigned NOT NULL,
    parent_id bigint unsigned NULL,
    user_id bigint unsigned NOT NULL,
    body varchar(1600) NOT NULL,
    state varchar(15) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'pending',
    decided_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    FOREIGN KEY (parent_id) REFERENCES cms_comments(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX cms_comments_public (entry_id,state,id DESC),
    INDEX cms_comments_review (state,id),
    INDEX cms_comments_author (user_id,created_at,id)
);

CREATE TABLE cms_comment_reports (
    comment_id bigint unsigned NOT NULL,
    user_id bigint unsigned NOT NULL,
    kind varchar(10) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    reason varchar(280) NOT NULL,
    closed_at datetime(6) NULL,
    created_at datetime(6) NOT NULL,
    PRIMARY KEY (comment_id,user_id,kind),
    FOREIGN KEY (comment_id) REFERENCES cms_comments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX cms_comments_reports_open (closed_at,created_at)
);

CREATE TABLE cms_comment_blocks (
    user_id bigint unsigned PRIMARY KEY,
    reason varchar(250) NOT NULL,
    ends_at datetime(6) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE ad_sponsored_briefs
    ADD created_by bigint unsigned NULL,
    ADD entry_id bigint unsigned NULL UNIQUE,
    ADD granted_item_id bigint unsigned NULL UNIQUE,
    ADD preferred_at datetime(6) NULL,
    ADD material json NULL,
    ADD campaign_id bigint unsigned NULL,
    ADD FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (entry_id) REFERENCES cms_entries(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (granted_item_id) REFERENCES finance_items(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (campaign_id) REFERENCES ad_campaigns(id) ON DELETE RESTRICT,
    ADD INDEX cms_sponsor_owner (created_by,id DESC);

CREATE TABLE cms_sponsor_media (
    brief_id bigint unsigned NOT NULL,
    media_id bigint unsigned NOT NULL,
    PRIMARY KEY (brief_id,media_id),
    FOREIGN KEY (brief_id) REFERENCES ad_sponsored_briefs(id) ON DELETE RESTRICT,
    FOREIGN KEY (media_id) REFERENCES portal_media(id) ON DELETE RESTRICT
);

INSERT IGNORE INTO finance_products (public_id,sku,name,description,kind,state,delivery,period_days) VALUES
('01KCMS1500STANDARDA0000001','cms-sponsored-standard','Artykuł sponsorowany Standard','Robocza propozycja 99 zł.','sponsored_article','draft','{"photos":4,"featured_days":0,"banner":false,"places":4,"terms":"cms-15"}',30),
('01KCMS1500STANDARDA0000002','cms-sponsored-premium','Artykuł sponsorowany Premium','Robocza propozycja 199 zł.','sponsored_article','draft','{"photos":8,"featured_days":7,"banner":false,"places":4,"terms":"cms-15"}',30),
('01KCMS1500STANDARDA0000003','cms-sponsored-front','Artykuł z ekspozycją główną','Robocza propozycja 299 zł.','sponsored_article','draft','{"photos":10,"featured_days":14,"banner":false,"places":2,"terms":"cms-15"}',30),
('01KCMS1500STANDARDA0000004','cms-sponsored-banner','Artykuł z banerem','Robocza propozycja od 399 zł.','sponsored_article','draft','{"photos":10,"featured_days":14,"banner":true,"places":2,"terms":"cms-15"}',30),
('01KCMS1500STANDARDA0000005','cms-sponsored-company','Prezentacja lokalnej firmy','Robocza propozycja od 149 zł.','sponsored_article','draft','{"photos":6,"featured_days":3,"banner":false,"places":4,"terms":"cms-15"}',30);

INSERT IGNORE INTO permissions (slug,name) VALUES
 ('cms.access','Dostęp do redakcji'),('cms.author','Tworzenie materiałów'),('cms.edit','Redagowanie materiałów'),
 ('cms.review','Korekta i weryfikacja'),('cms.publish','Publikowanie treści'),('cms.legal','Zatwierdzanie treści wrażliwych'),
 ('cms.taxonomy','Kategorie, autorzy i tagi'),('cms.seo','Metadane redakcyjne'),('cms.newsletters','Newsletter'),
 ('cms.sources','Źródła redakcyjne'),('cms.comments','Moderacja komentarzy'),('cms.settings','Konfiguracja CMS');

INSERT IGNORE INTO roles (slug,name) VALUES
 ('cms-autor','Autor CMS'),('cms-redaktor','Redaktor CMS'),('cms-wydawca','Wydawca CMS'),
 ('cms-korektor','Korektor CMS'),('cms-moderator','Moderator CMS'),('cms-administrator','Administrator CMS'),('cms-seo','Specjalista SEO');

INSERT IGNORE INTO permission_role (permission_id,role_id)
SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
WHERE p.slug LIKE 'cms.%' AND (
 r.slug IN ('administrator','superadministrator','cms-administrator')
 OR (r.slug='cms-autor' AND p.slug IN ('cms.access','cms.author'))
 OR (r.slug='cms-redaktor' AND p.slug IN ('cms.access','cms.author','cms.edit','cms.review','cms.taxonomy','cms.sources','cms.seo'))
 OR (r.slug='cms-wydawca' AND p.slug IN ('cms.access','cms.review','cms.publish'))
 OR (r.slug='cms-korektor' AND p.slug IN ('cms.access','cms.edit','cms.review'))
 OR (r.slug='cms-moderator' AND p.slug IN ('cms.access','cms.comments'))
 OR (r.slug='cms-seo' AND p.slug IN ('cms.access','cms.seo'))
);
