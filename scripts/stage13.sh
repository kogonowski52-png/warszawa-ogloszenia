#!/usr/bin/env bash
set -Eeuo pipefail
trap 'printf "[ERROR] Kontrola Etapu 13 przerwana w wierszu %s\\n" "$LINENO" >&2' ERR

repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
cd "$repo"
output="${STAGE12_OUTPUT_DIR:-$repo/test-results-stage13}"
mkdir -p "$repo/.stage03" "$output"
export STAGE12_OUTPUT_DIR="$output" STAGE10_OUTPUT_DIR="$output" STAGE09_OUTPUT_DIR="$output" STAGE05_SCREENSHOTS_DIR="$output/screenshots"
work=$(mktemp -d "$repo/.stage03/run.XXXXXXXX")
network="wu13-$(basename "$work" | cut -d. -f2 | tr '[:upper:]' '[:lower:]')"
db="${network}-mysql"
web="${network}-apache"
mail="${network}-smtp"
finance_web="${network}-finance"
sense_web="${network}-adsense"
root_web="${network}-ostroleka"
mysql80="${network}-mysql80"
image=wu-stage03-php:verify
http_port=${STAGE05_HTTP_PORT:-4180}
mail_port=${STAGE05_MAIL_PORT:-4280}
https_port=${STAGE05_HTTPS_PORT:-4443}
root_port=${STAGE14_OSTROLEKA_PORT:-4444}
http="http://127.0.0.1:$http_port"
https="https://127.0.0.1:$https_port"
root_password=$(openssl rand -hex 18)
app_password=$(openssl rand -hex 18)
diagnostics_token=$(openssl rand -hex 24)
app_key="base64:$(openssl rand -base64 32)"
package="$work/marketplace-premium-etap-15-az.zip"

cleanup() {
  local result=$?
  if [[ "$result" != 0 ]]; then
    docker logs --tail 60 "$web" >&2 || true
    docker logs --tail 20 "$db" >&2 || true
  fi
  docker rm -fv "$web" "$db" "$mail" "$mysql80" "$finance_web" "$sense_web" "$root_web" >/dev/null 2>&1 || true
  docker network rm "$network" >/dev/null 2>&1 || true
  rm -rf -- "$work"
}
trap cleanup EXIT

docker build -t "$image" deployment/apache
docker network create "$network" >/dev/null
docker run -d --name "$db" --network "$network" --network-alias mysql \
  -e MYSQL_ROOT_PASSWORD="$root_password" -e MYSQL_DATABASE=wu_reference -e MYSQL_USER=portal -e MYSQL_PASSWORD="$app_password" \
  mysql:8.4 --character-set-server=utf8mb4 --collation-server=utf8mb4_0900_ai_ci >/dev/null

db_admin() {
  docker exec -i -e MYSQL_PWD="$root_password" "$db" mysql --default-character-set=utf8mb4 -h127.0.0.1 -uroot "$@"
}

ready=0
for attempt in {1..60}; do
  if db_admin -Nse 'SELECT 1' >/dev/null 2>&1; then ready=1; break; fi
  sleep 1
done
[[ "$ready" == 1 ]]
db_admin <<'SQL'
CREATE DATABASE wu_foundation_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_upgrade CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_install CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_ostroleka CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_ostroleka_reference CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu06_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu07_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu09_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu12_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu10_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_adsense_ui CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu_finance_ui CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu08_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu14_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu14_1_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu15_benchmark CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT ALL ON wu_upgrade.* TO 'portal'@'%';
GRANT ALL ON wu_foundation_test.* TO 'portal'@'%';
GRANT ALL ON wu06_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu07_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu12_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu10_benchmark.* TO 'portal'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON wu_adsense_ui.* TO 'portal'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON wu_finance_ui.* TO 'portal'@'%';
GRANT ALL ON wu09_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu08_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu14_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu14_1_benchmark.* TO 'portal'@'%';
GRANT ALL ON wu15_benchmark.* TO 'portal'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON wu_install.* TO 'portal'@'%';
GRANT ALL ON wu_ostroleka_reference.* TO 'portal'@'%';
SQL

php_in() {
  local folder=$1 database=$2
  local runtime=local base_url="$http/ogloszenia"
  if [[ "$database" == wu_foundation_test || "$database" == wu*_benchmark ]]; then
    runtime=testing
    base_url=http://localhost
  fi
  shift 2
  docker run --rm --network "$network" --user "$(id -u):$(id -g)" \
    -v "$folder:/app" -v /etc/ssl/certs/ca-certificates.crt:/tmp/portal-ca.crt:ro -w /app \
    -e COMPOSER_HOME=/tmp/wu-composer -e COMPOSER_CAFILE=/tmp/portal-ca.crt \
    -e APP_KEY="$app_key" -e APP_ENV="$runtime" -e APP_URL="$base_url" \
    -e DB_HOST=mysql -e DB_DATABASE="$database" -e DB_USERNAME=portal -e DB_PASSWORD="$app_password" \
    "$image" "$@"
}

echo '=== Toolchain and dependencies ==='
php_in "$repo/portal" wu_reference php -v
php_in "$repo/portal" wu_reference composer --version
db_admin -Nse 'SELECT VERSION()'
php_in "$repo/portal" wu_reference composer validate --strict
php_in "$repo/portal" wu_reference composer install --prefer-dist --no-interaction --no-progress
npm audit | tee "$output/npm-audit-root.txt"
npm --prefix portal audit | tee "$output/npm-audit-portal.txt"
node --test tests/adsense-tcf.unit.mjs
npm --prefix portal run build

echo '=== Static analysis and MySQL tests ==='
python3 scripts/catalog-reference.py --check
php_in "$repo/portal" wu_reference sh -ec 'find app bin bootstrap config database lang public routes tests -type f -name "*.php" -print0 | xargs -0 -n 1 php -l'
docker run --rm -v "$repo/deployment:/files:ro" -w /files "$image" \
  sh -ec 'find public diagnostics -type f -name "*.php" -print0 | xargs -0 -n 1 php -l'
php_in "$repo/portal" wu_reference composer lint
php_in "$repo/portal" wu_reference php artisan migrate --seed --force
php_in "$repo/portal" wu_ostroleka_reference env PORTAL_PROFILE=ostroleka APP_URL="https://127.0.0.1:$root_port" php artisan migrate --seed --force
php_in "$repo/portal" wu_reference sh -ec 'php artisan view:cache
  find storage/framework/views -type f -name "*.php" -print0 | xargs -0 -n 1 php -l >/dev/null
  php artisan view:clear'
php_in "$repo/portal" wu_reference php vendor/bin/phpstan analyse --no-progress --memory-limit=512M
php_in "$repo/portal" wu_foundation_test php -d memory_limit=256M vendor/bin/phpunit | tee "$output/phpunit.txt"
php_in "$repo/portal" wu_foundation_test php -d memory_limit=128M vendor/bin/phpunit \
  --filter 'test_photo_limit_and_category_upload_quota_are_enforced|test_guest_draft_form_images_moderation_and_public_projection'
php_in "$repo/portal" wu_reference php artisan portal:cron --probe
php_in "$repo/portal" wu_reference php artisan portal:cron --probe
[[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_reference.audit_events WHERE kind='queue_probe'")" -ge 1 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_reference.jobs')" == 0 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_reference.failed_jobs')" == 0 ]]

echo '=== Assemble test archive ==='
stage="$work/package"
private="$stage/warszawa-private"
public="$stage/public_html/ogloszenia"
mkdir -p "$private" "$public/media" "$stage/diagnostics" "$stage/sql"
cp -R portal/app portal/bin portal/bootstrap portal/config portal/database portal/lang portal/resources portal/routes "$private/"
cp portal/artisan portal/composer.json portal/composer.lock portal/.env.example "$private/"
rm -f -- "$private/bootstrap/cache/"*.php
mkdir -p "$private/storage/app/private" "$private/storage/framework/cache/data" "$private/storage/framework/sessions" "$private/storage/framework/views" "$private/storage/logs"
cp -R portal/public/build portal/public/assets "$public/"
cp portal/public/.htaccess deployment/public/index.php deployment/public/cron-5min.php "$public/"
cp portal/public/media/.htaccess "$public/media/"
cp -R deployment/diagnostics/hosting-check.php deployment/diagnostics/hosting-check.local.example.php "$stage/diagnostics/"
cp docs/INSTALLATION_AZ_PL.md "$stage/INSTALACJA.md"
cp docs/DESIGN_PREMIUM_FINAL.md "$stage/WYGLAD_PORTALU.md"
cp docs/HOSTING_DIAGNOSTICS.md "$stage/DIAGNOSTYKA.md"
cp docs/UPGRADE_STAGE_12_TO_13.md "$stage/AKTUALIZACJA.md"
cp docs/ROOT_AND_SUBDIRECTORY_DEPLOYMENT.md "$stage/PROFILE_I_INSTALACJA.md"
cp docs/UPGRADE_STAGE_13_TO_14.md "$stage/AKTUALIZACJA_ETAP_14.md"
cp docs/UPGRADE_STAGE_14_FIX.md "$stage/AKTUALIZACJA_ETAP_14_FIX.md"
cp docs/UPGRADE_STAGE_14_TO_14_1.md "$stage/AKTUALIZACJA_ETAP_14_1.md"
cp docs/UPGRADE_STAGE_14_1_TO_15.md "$stage/AKTUALIZACJA_ETAP_15.md"
cp docs/{CMS_*,EDITORIAL_WORKFLOW,EDITORIAL_CALENDAR,LOCAL_EVENTS,SPONSORED_ARTICLES,RSS_IMPORT,NEWSLETTER,STAGE_15_ACCEPTANCE_MATRIX,STAGE15_PREVIEW,AUDYT_ETAPU_15}.md "$stage/"
cp docs/BACKUP_AND_RECOVERY.md "$stage/KOPIE_I_ODTWORZENIE.md"
cp docs/{SUPPORT_TICKETS,SUSPICIOUS_REGISTRATIONS,QUEUE_HISTORY,ADMIN_PAID_LISTINGS}.md "$stage/"
cp docs/{GUEST_PUBLICATION_ARCHITECTURE,GUEST_LISTINGS,GUEST_SERVICE_REQUESTS,GUEST_MESSAGING,GUEST_CHECKOUT,GUEST_SECURITY,GUEST_ACCOUNT_MERGE}.md "$stage/"
git rev-parse HEAD > "$stage/KOMMIT.txt"
cp docs/GOOGLE_OAUTH.md "$stage/GOOGLE_OAUTH.md"
cp docs/SMTP_CONFIGURATION.md "$stage/SMTP.md"
cp docs/ACCOUNT_SECURITY.md "$stage/BEZPIECZENSTWO_KONT.md"
cp docs/LISTING_LIFECYCLE.md "$stage/CYKLICZNE_ZADANIA.md"
cp docs/LISTING_IMPORT_EXPORT.md "$stage/IMPORT_EKSPORT.md"
cp docs/MAP_INTEGRATION.md "$stage/MAPY.md"
cp docs/LOCATION_DATA_SOURCES.md "$stage/ZRODLA_DANYCH.md"
cp docs/SAVED_SEARCHES.md "$stage/WYSZUKIWANIA_I_CRON.md"
cp docs/MESSAGING.md "$stage/WIADOMOSCI.md"
cp docs/MESSAGE_ATTACHMENTS.md "$stage/ZALACZNIKI.md"
cp docs/NOTIFICATION_QUEUE.md "$stage/POWIADOMIENIA_I_CRON.md"
cp docs/COMPANY_DIRECTORY.md "$stage/KATALOG_FIRM.md"
cp docs/SERVICE_REQUESTS.md "$stage/GIELDA_ZLECEN.md"
cp docs/LEAD_PRIVACY.md "$stage/PRYWATNOSC_ZLECEN.md"
cp docs/MONETIZATION.md "$stage/MONETYZACJA.md"
cp docs/ADVERTISING.md "$stage/REKLAMY.md"
cp docs/AD_PRIVACY.md "$stage/PRYWATNOSC_REKLAM.md"
cp docs/ADSENSE.md "$stage/ADSENSE.md"
cp docs/CMP.md "$stage/CMP.md"
cp docs/HOSTING_AZ_PL.md "$stage/HOSTING_AZ_PL.md"
cp docs/PAYMENTS.md "$stage/PLATNOSCI.md"
cp docs/KSEF_20.md "$stage/KSEF.md"
cp docs/RECURRING_PAYMENTS.md "$stage/ODNOWIENIA.md"
cp docs/PRODUCTION_PAYMENT_CHECKLIST.md "$stage/AKTYWACJA_PLATNOSCI.md"

php_in "$private" wu_reference composer install --no-dev --no-interaction --no-progress --prefer-dist --classmap-authoritative
php_in "$private" wu_reference composer check-platform-reqs --no-dev
rm -f -- "$private/bootstrap/cache/"*.php

dump() {
  docker exec -e MYSQL_PWD="$root_password" "$db" mysqldump -uroot \
    --single-transaction --skip-lock-tables --set-gtid-purged=OFF --no-tablespaces \
    --skip-add-drop-table --skip-comments "$@"
}
reference_tables=(migrations categories locations roles permissions permission_role identity_installations category_listing_rules \
    catalog_settings catalog_dictionaries catalog_dictionary_entries catalog_attributes catalog_category_attributes catalog_vocabulary search_synonyms communication_settings company_settings company_tiers request_market_settings request_form_sets request_category_forms lead_products finance_settings finance_products mon_settings ad_settings ad_formats ad_placements ad_rollup_state adsense_settings adsense_routes adsense_placements
    portal_installation guest_publication_settings cms_settings)
{
  dump --no-data wu_reference
  dump --no-create-info wu_reference "${reference_tables[@]}"
} > "$stage/sql/install.sql"
{
  dump --no-data wu_ostroleka_reference
  dump --no-create-info wu_ostroleka_reference "${reference_tables[@]}"
} > "$stage/sql/install-ostroleka.sql"
{
  cat portal/database/sql/14-admin-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/14-admin-seed.sql
  cat <<'SQL'
INSERT INTO portal_installation (id,profile_key) VALUES (1,'warszawa');
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000014_create_portal_administration', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-13-to-14.sql"
{
  cat portal/database/sql/14-fix-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/14-fix-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_14_000015_complete_portal_administration', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-14-to-14-fix.sql"
cat "$stage/sql/upgrade-13-to-14.sql" "$stage/sql/upgrade-14-to-14-fix.sql" > "$stage/sql/upgrade-13-3-to-14-fix.sql"
{
  cat portal/database/sql/14-1-guest-schema.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_14_000016_enable_guest_publications', COALESCE(MAX(batch),0)+1 FROM migrations;
SQL
} > "$stage/sql/upgrade-14-fix-to-14-1.sql"
{
  cat portal/database/sql/15-cms-schema.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_14_000017_create_editorial_cms', COALESCE(MAX(batch),0)+1 FROM migrations;
SQL
} > "$stage/sql/upgrade-14-1-to-15.sql"
{
  cat portal/database/sql/05-listings-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/05-listings-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration, batch)
SELECT '2026_12_02_000005_expand_listings', COALESCE(MAX(batch), 0) + 1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-04-to-05.sql"
{
  cat portal/database/sql/06-catalog-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/06-catalog-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000006_expand_catalog_search', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-05-to-06.sql"
{
  cat portal/database/sql/07-communications-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/07-communications-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000007_create_communications', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-06-to-07.sql"

{
  cat portal/database/sql/08-companies-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/08-companies-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000008_expand_companies', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-07-to-08.sql"

{
  cat portal/database/sql/09-service-requests-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/09-service-requests-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000009_create_service_requests', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-08-to-09.sql"
{
  cat portal/database/sql/10-finance-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/10-finance-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000010_create_finance', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-09-to-10.sql"


echo '=== Update from the Stage 04 schema on a separate MySQL database ==='
{
  cat portal/database/sql/11-monetization-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/11-monetization-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000011_create_monetization', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-10-to-11.sql"

{
  cat portal/database/sql/12-advertising-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/12-advertising-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000012_create_advertising', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-11-to-12.sql"

{
  cat portal/database/sql/13-adsense-schema.sql
  printf '\nSTART TRANSACTION;\n'
  cat portal/database/sql/13-adsense-seed.sql
  cat <<'SQL'
INSERT INTO migrations (migration,batch)
SELECT '2026_12_02_000013_create_adsense', COALESCE(MAX(batch),0)+1 FROM migrations;
COMMIT;
SQL
} > "$stage/sql/upgrade-12-to-13.sql"



php_in "$repo/portal" wu_upgrade php artisan migrate --force --seed \
  --path=database/migrations/2026_12_02_000001_create_identity_tables.php \
  --path=database/migrations/2026_12_02_000002_create_catalog_tables.php \
  --path=database/migrations/2026_12_02_000003_create_runtime_tables.php \
  --path=database/migrations/2026_12_02_000004_create_account_security.php
db_admin wu_upgrade <<'SQL'
INSERT INTO users (public_id, name, email, password, account_type)
VALUES ('01JC3S7X0N6XBPACWDT14R6T98', 'Konto z poprzedniej wersji', 'legacy@example.test', 'legacy-hash-fixture', 'company');
INSERT INTO user_profiles (user_id,bio) SELECT id,'Próba zachowania profilu' FROM users;
INSERT INTO sessions (id,user_id,payload,last_activity) SELECT 'sesja-przed-aktualizacja',id,'testowy-ladunek',UNIX_TIMESTAMP() FROM users;
INSERT INTO company_profiles (user_id,name,nip,address,postal_code,city,contact_name,contact_email)
SELECT id,'Firma z Etapu 04','5260250274','Ulica próbna','00-010','Warszawa','Użytkownik testowy','firma@example.test' FROM users;
INSERT INTO user_consents (user_id,kind,document_version,granted,occurred_at) SELECT id,'terms','ci-previous',1,UTC_TIMESTAMP() FROM users;
INSERT INTO cache (`key`,value,expiration) VALUES ('ci:previous-config','zachowana-wartosc',UNIX_TIMESTAMP()+86400);
INSERT INTO role_user (role_id, user_id)
SELECT r.id, u.id FROM roles r JOIN users u ON u.email='legacy@example.test' WHERE r.slug='administrator';
INSERT INTO listings (public_id, owner_id, category_id, location_id, title, description, status, published_at, price_grosze)
SELECT '01JC3S7X0N6XBPACWDT14R6T97', u.id, c.id, l.id, 'Zachowana oferta', 'Kontrola migracji', 'published', UTC_TIMESTAMP(), 125050
FROM users u JOIN categories c ON c.slug='uslugi' JOIN locations l ON l.slug='mokotow';
SQL
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 4 ]]
dump wu_upgrade > "$work/pre-upgrade.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-04-to-05.sql"
verify_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 5 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.users WHERE email='legacy@example.test' AND password='legacy-hash-fixture' AND public_id <> ''")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.listings WHERE price_grosze=125050 AND catalog_active=1')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.role_user u JOIN wu_upgrade.roles r ON r.id=u.role_id WHERE r.slug='administrator'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.sessions WHERE id='sesja-przed-aktualizacja' AND payload='testowy-ladunek'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_profiles WHERE nip='5260250274'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.user_profiles WHERE bio='Próba zachowania profilu'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.user_consents WHERE kind='terms' AND document_version='ci-previous'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.cache WHERE value='zachowana-wartosc'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 40 ]]
}
verify_upgrade db_admin

echo '=== Upgrade from the Stage 05 schema on MySQL 8.4 ==='
db_admin wu_upgrade <<'SQL'
UPDATE listings SET parameters=JSON_OBJECT('service_type','Starsze dane'),slug='zachowana-oferta' WHERE price_grosze=125050;
UPDATE category_listing_rules r JOIN categories c ON c.id=r.category_id
SET r.policy=JSON_SET(r.policy,'$.duration',60) WHERE c.slug='uslugi';
CREATE TABLE previous_catalog_ids (surface varchar(12),slug varchar(100),id bigint unsigned);
INSERT INTO previous_catalog_ids SELECT 'category',slug,id FROM categories;
INSERT INTO previous_catalog_ids SELECT 'location',slug,id FROM locations;
SQL
dump wu_upgrade > "$work/pre-upgrade-05.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-05-to-06.sql"
verify_catalog_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 6 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 48 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.users WHERE email='legacy@example.test'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.company_profiles')" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.listings WHERE price_grosze=125050 AND slug='zachowana-oferta' AND JSON_UNQUOTE(JSON_EXTRACT(parameters,'$.service_type'))='Starsze dane'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.category_listing_rules r JOIN wu_upgrade.categories c ON c.id=r.category_id WHERE c.slug='uslugi' AND JSON_EXTRACT(r.policy,'$.duration')=60")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.previous_catalog_ids p LEFT JOIN wu_upgrade.categories c ON p.slug=c.slug AND p.id=c.id WHERE p.surface='category' AND c.id IS NULL")" == 0 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.previous_catalog_ids p LEFT JOIN wu_upgrade.locations l ON p.slug=l.slug AND p.id=l.id WHERE p.surface='location' AND l.id IS NULL")" == 0 ]]
}
verify_catalog_upgrade db_admin

echo '=== Upgrade from the Stage 06 schema on MySQL 8.4 ==='
db_admin wu_upgrade <<'SQL'
INSERT INTO listing_favorites (user_id,listing_id,created_at)
SELECT owner_id,id,UTC_TIMESTAMP() FROM listings WHERE slug='zachowana-oferta';
INSERT INTO listing_images (listing_id,file_key,digest,bytes,width,height,position,created_at)
SELECT id,REPEAT('a',32),REPEAT('b',64),5120,320,240,1,UTC_TIMESTAMP()
FROM listings WHERE slug='zachowana-oferta';
UPDATE listings l JOIN listing_images i ON l.id=i.listing_id SET l.cover_image_id=i.id WHERE l.slug='zachowana-oferta';
UPDATE user_profiles p JOIN users u ON u.id=p.user_id SET p.email_messages=0 WHERE u.email='legacy@example.test';
INSERT INTO saved_searches (public_id,user_id,name,criteria,frequency,publication_cursor,last_alert_at,created_at,updated_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T51',id,'Zapisany filtr z Etapu 06',JSON_OBJECT('values',JSON_OBJECT('q','remont')),
    'weekly',429,UTC_TIMESTAMP()-INTERVAL 1 DAY,UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM users WHERE email='legacy@example.test';
SQL
dump wu_upgrade > "$work/pre-upgrade-06.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-06-to-07.sql"
verify_communication_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 7 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 56 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.users WHERE email='legacy@example.test' AND password='legacy-hash-fixture'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.company_profiles')" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.listings WHERE price_grosze=125050 AND slug='zachowana-oferta' AND JSON_UNQUOTE(JSON_EXTRACT(parameters,'$.service_type'))='Starsze dane'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.saved_searches WHERE publication_cursor=429 AND frequency='weekly' AND last_alert_at IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.listing_favorites')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.listings l JOIN wu_upgrade.listing_images i ON l.cover_image_id=i.id AND i.listing_id=l.id WHERE l.slug='zachowana-oferta' AND i.file_key=REPEAT('a',32) AND i.bytes=5120")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.user_profiles p JOIN wu_upgrade.users u ON p.user_id=u.id WHERE u.email='legacy@example.test' AND p.email_messages=0")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.category_listing_rules r JOIN wu_upgrade.categories c ON c.id=r.category_id WHERE c.slug='uslugi' AND JSON_EXTRACT(r.policy,'$.duration')=60")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.locations WHERE kind='district'")" == 18 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.notifications')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.communication_settings WHERE id=1')" == 1 ]]
}
verify_communication_upgrade db_admin

echo '=== Upgrade from the Stage 07 schema on MySQL 8.4 ==='
db_admin wu_upgrade <<'SQL'
INSERT INTO users (public_id,name,email,password,email_verified_at)
VALUES ('01JC3S7X0N6XBPACWDT14R6T50','Klient z Etapu 07','legacy-client@example.test','testowy-hash-klienta',UTC_TIMESTAMP());
INSERT INTO message_threads (public_id,listing_id,initiator_id,owner_id,company_id,listing_title,last_position,created_at,activity_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T53',l.id,u.id,l.owner_id,p.user_id,l.title,1,UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM listings l JOIN users u ON u.email='legacy-client@example.test' JOIN company_profiles p ON p.user_id=l.owner_id WHERE l.slug='zachowana-oferta';
INSERT INTO message_members (thread_id,user_id,activity_at,read_position)
SELECT id,initiator_id,UTC_TIMESTAMP(),1 FROM message_threads
UNION ALL SELECT id,owner_id,UTC_TIMESTAMP(),0 FROM message_threads;
INSERT INTO messages (thread_id,position,sender_id,client_key,request_hash,body,created_at)
SELECT id,1,initiator_id,UUID(),REPEAT('b',64),'Treść rozmowy z Etapu 07',UTC_TIMESTAMP() FROM message_threads;
INSERT INTO message_attachments (public_id,thread_id,user_id,message_id,upload_key,file_key,digest,bytes,created_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T52',thread_id,sender_id,id,UUID(),REPEAT('c',32),REPEAT('d',64),1024,UTC_TIMESTAMP() FROM messages;
INSERT INTO notifications (public_id,user_id,type,event_key,reference,event_position,label,in_app,created_at)
SELECT '01JC3S7X0N6XBPACWDT14R6T54',owner_id,'message','migration-07-message',public_id,1,'Starsze powiadomienie',1,UTC_TIMESTAMP()
FROM message_threads;
INSERT INTO notification_preferences (user_id,topic,in_app,email)
SELECT owner_id,'messages',1,'daily' FROM message_threads;
INSERT INTO account_events (actor_id,subject_id,kind,details,occurred_at)
SELECT owner_id,initiator_id,'test.przed-08',JSON_OBJECT('kod','kontrola'),UTC_TIMESTAMP() FROM message_threads;
SQL
dump wu_upgrade > "$work/pre-upgrade-07.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-07-to-08.sql"
verify_company_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 8 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 65 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_profiles WHERE nip='5260250274'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.company_sites')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.company_tiers')" == 4 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.listings WHERE slug='zachowana-oferta' AND price_grosze=125050 AND company_site_id IS NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.message_threads t JOIN wu_upgrade.messages m ON m.thread_id=t.id JOIN wu_upgrade.message_attachments a ON a.message_id=m.id WHERE t.listing_id IS NOT NULL AND t.company_site_id IS NULL AND m.operator_id IS NULL AND m.body='Treść rozmowy z Etapu 07' AND a.bytes=1024")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.message_members')" == 2 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.notifications n JOIN wu_upgrade.message_threads t ON n.reference=t.public_id WHERE n.event_key='migration-07-message' AND n.event_position=1")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.notification_preferences WHERE topic='messages' AND email='daily'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.account_events WHERE kind='test.przed-08' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.kod'))='kontrola'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.saved_searches WHERE publication_cursor=429')" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
}
verify_company_upgrade db_admin

echo '=== Upgrade from the Stage 08 schema on MySQL 8.4 ==='
db_admin wu_upgrade < tests-portal/fixtures/upgrade-stage08.sql
dump wu_upgrade > "$work/pre-upgrade-08.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-08-to-09.sql"
verify_request_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 9 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 74 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.request_form_sets')" == 39 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.service_requests')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.lead_products')" == 6 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_reviews WHERE basis='confirmed_service' AND body='Zachowana opinia Etapu 08'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_sites c JOIN wu_upgrade.company_members m ON m.company_id=c.id JOIN wu_upgrade.company_entries e ON e.company_id=c.id JOIN wu_upgrade.company_grants g ON g.company_id=c.id WHERE c.nip='9918002307' AND m.role='employee' AND e.kind='project' AND g.tier='pro'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.message_threads t JOIN wu_upgrade.messages m ON m.thread_id=t.id JOIN wu_upgrade.message_attachments a ON a.message_id=m.id WHERE t.request_context_key=0 AND t.service_request_id IS NULL AND m.body='Treść rozmowy z Etapu 07' AND a.bytes=1024")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.message_threads WHERE company_site_id IS NOT NULL AND request_context_key=0 AND company_service_key>0")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.listings WHERE slug='zachowana-oferta' AND price_grosze=125050")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
}
verify_request_upgrade db_admin

echo '=== Upgrade from the Stage 09 schema on MySQL 8.4 ==='
db_admin wu_upgrade < tests-portal/fixtures/upgrade-stage09.sql
dump wu_upgrade > "$work/pre-upgrade-09.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-09-to-10.sql"
verify_finance_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 10 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 102 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_products WHERE state='active'")" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.finance_orders')" == 0 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.lead_grants g JOIN wu_upgrade.lead_ledger l ON l.grant_id=g.id WHERE l.entry_key='upgrade-stage09-credit' AND g.finance_item_id IS NULL AND g.available=19 AND g.total=21")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.service_requests r JOIN wu_upgrade.request_offers o ON o.request_id=r.id WHERE r.title='Zachowane zlecenie Etapu 09' AND o.amount_grosze=790000")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_grants WHERE tier='pro' AND finance_item_id IS NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.company_reviews WHERE body='Zachowana opinia Etapu 08'")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
}
verify_finance_upgrade db_admin

echo '=== Upgrade from the Stage 10 schema on MySQL 8.4 ==='
db_admin wu_upgrade < tests-portal/fixtures/upgrade-stage10.sql
dump wu_upgrade > "$work/pre-upgrade-10.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-10-to-11.sql"
verify_monetization_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 11 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 112 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_products WHERE state='active'")" == 0 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_orders WHERE number='UPG-ETAP-10' AND gross=1230 AND refunded=123 AND captured_payment_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_refunds WHERE remote_id='REFUND-LEGACY' AND gross=123 AND state='confirmed'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.lead_grants WHERE source='purchase' AND component_slot=0 AND available=7 AND finance_item_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.mon_promotions')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.mon_credits')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.sessions')" == 1 ]]
}
verify_monetization_upgrade db_admin

echo '=== Upgrade from the Stage 11 schema on MySQL 8.4 ==='
db_admin wu_upgrade < tests-portal/fixtures/upgrade-stage11.sql
dump wu_upgrade > "$work/pre-upgrade-11.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-11-to-12.sql"
verify_advertising_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 12 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 122 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_placements WHERE enabled=1 AND bookable=1')" == 25 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_formats')" == 8 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_campaigns')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_events')" == 0 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.ad_settings WHERE enabled=0 AND sales_enabled=0")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_orders WHERE number='UPG-ETAP-10' AND gross=1230 AND refunded=123 AND captured_payment_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.mon_finance_days WHERE day='2026-12-01' AND gross=1230")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.mon_settings WHERE id=1 AND JSON_VALUE(options,'$.trial_days')=21")" == 1 ]]
}
verify_advertising_upgrade db_admin

echo '=== Upgrade from the Stage 12 schema on MySQL 8.4 ==='
db_admin wu_upgrade < tests-portal/fixtures/upgrade-stage12.sql
dump wu_upgrade > "$work/pre-upgrade-12.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-12-to-13.sql"
verify_adsense_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 13 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.permission_role')" == 125 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.adsense_settings WHERE mode='off' AND publisher IS NULL")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.adsense_placements WHERE enabled=0 AND unit IS NULL')" == 25 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.adsense_daily')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_campaigns WHERE used_units=1 AND spent_milli_grosze=315')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.ad_creatives WHERE title='Kreacja historyczna' AND state='approved'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.ad_bookings WHERE state='confirmed' AND order_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.ad_booking_slots')" == 1 ]]
  [[ "$("$client" -Nse 'SELECT SUM(cost_milli_grosze) FROM wu_upgrade.ad_events')" == 315 ]]
  [[ "$("$client" -Nse 'SELECT SUM(units) FROM wu_upgrade.ad_daily')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.ad_audit WHERE action='fixture.payment'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.lead_grants WHERE source='purchase' AND available=7")" == 1 ]]
}
verify_adsense_upgrade db_admin
verify_administration_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 14 ]]
  [[ "$("$client" -Nse 'SELECT profile_key FROM wu_upgrade.portal_installation WHERE id=1')" == warszawa ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.portal_appearance_versions')" == 0 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse 'SELECT SUM(cost_milli_grosze) FROM wu_upgrade.ad_events')" == 315 ]]
  [[ "$("$client" -Nse 'SELECT SUM(units) FROM wu_upgrade.ad_daily')" == 1 ]]
}
echo '=== Upgrade from the Stage 13.3 schema on MySQL 8.4 ==='
dump wu_upgrade > "$work/pre-upgrade-13-3.sql"
db_admin wu_upgrade < "$stage/sql/upgrade-13-to-14.sql"
verify_administration_upgrade db_admin
verify_fix_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 15 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.support_tickets')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.queue_history')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.admin_audit_events WHERE operation="fixture.before-fix"')" == 1 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse 'SELECT SUM(cost_milli_grosze) FROM wu_upgrade.ad_events')" == 315 ]]
}
prepare_fix_upgrade() {
  "$1" -e "INSERT INTO $2.admin_audit_events (correlation,operation,object_type,object_key,fields,result,occurred_at)
    VALUES ('01JC3S7X0N6XBPACWDT14R6T99','fixture.before-fix','installation','test',JSON_OBJECT(),'success',UTC_TIMESTAMP());"
}
prepare_fix_upgrade db_admin wu_upgrade
db_admin wu_upgrade < "$stage/sql/upgrade-14-to-14-fix.sql"
verify_fix_upgrade db_admin
prepare_guest_upgrade() {
  "$1" -e "INSERT INTO $2.service_requests (public_id,guest_digest,creation_key,draft_data,search_text,created_at,updated_at)
    VALUES ('01JC3S7X0N6XBPACWDT14R6T98',SHA2('legacy-stage-14-draft',256),'93fe92e6-852b-46c7-b34d-382bfe758f88',JSON_OBJECT(),'',
      UTC_TIMESTAMP(6),UTC_TIMESTAMP(6));"
}
verify_guest_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 16 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.guest_publication_owners')" == 0 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.service_requests WHERE public_id='01JC3S7X0N6XBPACWDT14R6T98'
    AND owner_id IS NULL AND guest_owner_id IS NULL AND guest_verified_at IS NULL AND guest_digest IS NOT NULL AND state='draft'")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.service_requests WHERE title='Zachowane zlecenie Etapu 09' AND owner_id IS NOT NULL AND guest_owner_id IS NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_orders WHERE number='UPG-ETAP-10' AND user_id IS NOT NULL AND guest_owner_id IS NULL
    AND gross=1230 AND refunded=123 AND captured_payment_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_upgrade.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
}
echo '=== Upgrade from the Stage 14 FIX schema on MySQL 8.4 ==='
prepare_guest_upgrade db_admin wu_upgrade
db_admin wu_upgrade < "$stage/sql/upgrade-14-fix-to-14-1.sql"
verify_guest_upgrade db_admin
verify_cms_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.migrations')" == 17 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.cms_entries')" == 0 ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_upgrade.cms_settings')" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_products WHERE kind='sponsored_article' AND state='draft' AND sku LIKE 'cms-sponsored-%'")" == 5 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.service_requests WHERE title='Zachowane zlecenie Etapu 09' AND owner_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse "SELECT COUNT(*) FROM wu_upgrade.finance_orders WHERE number='UPG-ETAP-10' AND gross=1230 AND refunded=123 AND captured_payment_id IS NOT NULL")" == 1 ]]
  [[ "$("$client" -Nse 'SELECT SUM(cost_milli_grosze) FROM wu_upgrade.ad_events')" == 315 ]]
}
echo '=== Upgrade from the Stage 14.1 schema on MySQL 8.4 ==='
db_admin wu_upgrade < "$stage/sql/upgrade-14-1-to-15.sql"
verify_cms_upgrade db_admin
verify_direct_fix_upgrade() {
  local client=$1
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_fix_direct.migrations')" == 15 ]]
  [[ "$("$client" -Nse 'SELECT profile_key FROM wu_fix_direct.portal_installation WHERE id=1')" == warszawa ]]
  [[ "$("$client" -Nse 'SELECT COUNT(*) FROM wu_fix_direct.support_tickets')" == 0 ]]
  [[ "$("$client" -Nse "SELECT SUM(gross) FROM wu_fix_direct.finance_documents WHERE number IN ('TEST-FV-10','TEST-KOR-10')")" == 1107 ]]
  [[ "$("$client" -Nse 'SELECT SUM(cost_milli_grosze) FROM wu_fix_direct.ad_events')" == 315 ]]
}
db_admin -e 'CREATE DATABASE wu_fix_direct CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_admin wu_fix_direct < "$work/pre-upgrade-13-3.sql"
db_admin wu_fix_direct < "$stage/sql/upgrade-13-3-to-14-fix.sql"
verify_direct_fix_upgrade db_admin


echo '=== Clean import and upgrade on MySQL 8.0 ==='
docker run -d --name "$mysql80" --network "$network" -e MYSQL_ROOT_PASSWORD="$root_password" mysql:8.0 >/dev/null
db_80() { docker exec -i -e MYSQL_PWD="$root_password" "$mysql80" mysql --default-character-set=utf8mb4 -h127.0.0.1 -uroot "$@"; }
ready=0
for attempt in {1..60}; do
  if db_80 -Nse 'SELECT 1' >/dev/null 2>&1; then ready=1; break; fi
  sleep 1
done
[[ "$ready" == 1 ]]
db_80 -e 'CREATE DATABASE wu_clean CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; CREATE DATABASE wu_upgrade CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; CREATE DATABASE wu_ostroleka CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_clean < "$stage/sql/install.sql"
db_80 wu_ostroleka < "$stage/sql/install-ostroleka.sql"
[[ "$(db_80 -Nse 'SELECT profile_key FROM wu_ostroleka.portal_installation WHERE id=1')" == ostroleka ]]
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_ostroleka.users')" == 0 ]]
db_80 wu_upgrade < "$work/pre-upgrade.sql"
db_80 wu_upgrade < "$stage/sql/upgrade-04-to-05.sql"
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_clean.migrations')" == 17 ]]
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_clean.guest_publication_owners')" == 0 ]]
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_ostroleka.guest_publication_settings')" == 1 ]]
verify_upgrade db_80
db_80 -e 'CREATE DATABASE wu_upgrade05 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade05 < "$work/pre-upgrade-05.sql"
db_80 wu_upgrade05 < "$stage/sql/upgrade-05-to-06.sql"
verify_mysql80_stage05() { db_80 "$1" "${2//wu_upgrade./wu_upgrade05.}"; }
verify_catalog_upgrade verify_mysql80_stage05
db_80 -e 'CREATE DATABASE wu_upgrade06 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade06 < "$work/pre-upgrade-06.sql"
db_80 wu_upgrade06 < "$stage/sql/upgrade-06-to-07.sql"
verify_mysql80_stage06() { db_80 "$1" "${2//wu_upgrade./wu_upgrade06.}"; }
verify_communication_upgrade verify_mysql80_stage06
db_80 -e 'CREATE DATABASE wu_upgrade07 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade07 < "$work/pre-upgrade-07.sql"
db_80 wu_upgrade07 < "$stage/sql/upgrade-07-to-08.sql"
verify_mysql80_stage07() { db_80 "$1" "${2//wu_upgrade./wu_upgrade07.}"; }
verify_company_upgrade verify_mysql80_stage07
db_80 -e 'CREATE DATABASE wu_upgrade08 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade08 < "$work/pre-upgrade-08.sql"
db_80 wu_upgrade08 < "$stage/sql/upgrade-08-to-09.sql"
verify_mysql80_stage08() { db_80 "$1" "${2//wu_upgrade./wu_upgrade08.}"; }
verify_request_upgrade verify_mysql80_stage08
db_80 -e 'CREATE DATABASE wu_upgrade09 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade09 < "$work/pre-upgrade-09.sql"
db_80 wu_upgrade09 < "$stage/sql/upgrade-09-to-10.sql"
verify_mysql80_stage09() { db_80 "$1" "${2//wu_upgrade./wu_upgrade09.}"; }
verify_finance_upgrade verify_mysql80_stage09
db_80 -e 'CREATE DATABASE wu_upgrade10 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade10 < "$work/pre-upgrade-10.sql"
db_80 wu_upgrade10 < "$stage/sql/upgrade-10-to-11.sql"
verify_mysql80_stage10() { db_80 "$1" "${2//wu_upgrade./wu_upgrade10.}"; }
verify_monetization_upgrade verify_mysql80_stage10
db_80 -e 'CREATE DATABASE wu_upgrade11 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade11 < "$work/pre-upgrade-11.sql"
db_80 wu_upgrade11 < "$stage/sql/upgrade-11-to-12.sql"
verify_mysql80_stage11() { db_80 "$1" "${2//wu_upgrade./wu_upgrade11.}"; }
verify_advertising_upgrade verify_mysql80_stage11
db_80 -e 'CREATE DATABASE wu_upgrade12 CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_upgrade12 < "$work/pre-upgrade-12.sql"
db_80 wu_upgrade12 < "$stage/sql/upgrade-12-to-13.sql"
verify_mysql80_stage12() { db_80 "$1" "${2//wu_upgrade./wu_upgrade12.}"; }
verify_adsense_upgrade verify_mysql80_stage12
db_80 wu_upgrade12 < "$stage/sql/upgrade-13-to-14.sql"
verify_administration_upgrade verify_mysql80_stage12
prepare_fix_upgrade db_80 wu_upgrade12
db_80 wu_upgrade12 < "$stage/sql/upgrade-14-to-14-fix.sql"
verify_fix_upgrade verify_mysql80_stage12
echo '=== Upgrade from the Stage 14 FIX schema on MySQL 8.0 ==='
prepare_guest_upgrade db_80 wu_upgrade12
db_80 wu_upgrade12 < "$stage/sql/upgrade-14-fix-to-14-1.sql"
verify_guest_upgrade verify_mysql80_stage12
echo '=== Upgrade from the Stage 14.1 schema on MySQL 8.0 ==='
db_80 wu_upgrade12 < "$stage/sql/upgrade-14-1-to-15.sql"
verify_cms_upgrade verify_mysql80_stage12
db_80 -e 'CREATE DATABASE wu_fix_direct CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_80 wu_fix_direct < "$work/pre-upgrade-13-3.sql"
db_80 wu_fix_direct < "$stage/sql/upgrade-13-3-to-14-fix.sql"
verify_direct_fix_upgrade db_80
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_clean.adsense_placements WHERE enabled=0')" == 29 ]]
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_clean.ad_placements')" == 29 ]]
[[ "$(db_80 -Nse 'SELECT COUNT(*) FROM wu_clean.ad_events')" == 0 ]]

db_80 -Nse 'SELECT VERSION()'
docker rm -fv "$mysql80" >/dev/null

# Normalize the release before archiving so the FTPS rehearsal uses the ZIP's own modes.
chmod -R u=rwX,g=rX,o= "$private"
find "$stage" -type d ! -path "$private" ! -path "$private/*" -exec chmod 755 {} +
find "$stage" -type f ! -path "$private/*" -exec chmod 644 {} +

python3 - "$stage" "$package" <<'PY'
from hashlib import sha256
from pathlib import Path
from stat import S_IMODE
from sys import argv
from zipfile import ZIP_DEFLATED, ZipFile

stage, destination = map(Path, argv[1:])
files = sorted(p for p in stage.rglob('*') if p.is_file())
assert not any(p.name in ('.env', 'hosting-check.local.php') for p in files)
assert not (stage / 'public_html/index.php').exists()
assert not (stage / 'public_html/ogloszenia/vendor').exists()
assert not (stage / 'public_html/ogloszenia/resources').exists()
import re
for line in (stage / 'warszawa-private/.env.example').read_text().splitlines():
    if re.match(r'^(FINANCE|PORTAL_ADSENSE|GUEST_TURNSTILE)_.*_(CRC|KEY|SECRET|TOKEN)=', line):
        assert line.endswith('=')
assert not any(p.name in ('finance-fixture.php', 'finance-sessions', 'monetization-fixture.php', 'monetization-targets', 'advertising-fixture.php', 'advertising-targets', 'advertising-sessions') for p in files)
(stage / 'SHA256SUMS').write_text(''.join(f'{sha256(f.read_bytes()).hexdigest()}  {f.relative_to(stage)}\n' for f in files))
(stage / 'SHA256SUMS').chmod(0o644)
with ZipFile(destination, 'w', compression=ZIP_DEFLATED, compresslevel=6) as archive:
    for folder in sorted(p for p in stage.rglob('*') if p.is_dir()):
        archive.mkdir(str(folder.relative_to(stage)), S_IMODE(folder.stat().st_mode))
    for file in files + [stage / 'SHA256SUMS']:
        archive.write(file, file.relative_to(stage))
    assert archive.testzip() is None
PY

echo '=== Simulated FTPS upload and phpMyAdmin SQL import ==='
release="$work/hosting"
mkdir "$release"
unzip -q "$package" -d "$release"
(cd "$release" && sha256sum --check --quiet SHA256SUMS)
[[ -z "$(find "$release/public_html" -type f ! -perm 0644 -print -quit)" ]]
[[ -z "$(find "$release/public_html" -type d ! -perm 0755 -print -quit)" ]]
[[ -z "$(find "$release/warszawa-private" -perm /007 -print -quit)" ]]
archive=$(basename "$package")
python3 scripts/check-release-safety.py --zip "$package" --installation
(cd "$work" && sha256sum "$archive" > "$archive.sha256")
cp "$package" "$package.sha256" "$stage/sql/upgrade-08-to-09.sql" "$stage/sql/upgrade-09-to-10.sql" "$stage/sql/upgrade-10-to-11.sql" "$stage/sql/upgrade-11-to-12.sql" "$stage/sql/upgrade-12-to-13.sql" "$stage/sql/upgrade-13-to-14.sql" "$stage/sql/upgrade-13-3-to-14-fix.sql" "$stage/sql/upgrade-14-to-14-fix.sql" "$stage/sql/upgrade-14-fix-to-14-1.sql" "$stage/sql/install.sql" "$stage/sql/install-ostroleka.sql" "$output/"
cp "$stage/sql/upgrade-14-1-to-15.sql" "$output/"
db_admin wu_install < "$release/sql/install.sql"
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.migrations')" == 17 ]]
for table in cms_entries cms_publications cms_categories cms_authors cms_subscribers cms_newsletters cms_sources cms_events cms_tokens; do
  [[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_install.$table")" == 0 ]]
done
for table in guest_publication_owners guest_publication_tokens guest_publication_audit guest_publication_threads guest_publication_messages; do
  [[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_install.$table")" == 0 ]]
done
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.guest_publication_settings')" == 1 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.users')" == 0 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.listings')" == 0 ]]
for table in company_sites company_entries company_reviews company_assets company_daily_metrics company_metric_events company_reply_templates service_requests request_offers request_awards request_images request_matches lead_access lead_ledger finance_orders finance_payments finance_documents finance_sellers finance_buyers finance_refunds finance_ksef_jobs ad_advertisers ad_campaigns ad_creatives ad_bookings ad_events ad_daily ad_sponsored_briefs ad_daily_archive adsense_daily adsense_categories adsense_reviews support_tickets support_posts registration_cases queue_history queue_history_events listing_admin_batches; do
  [[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_install.$table")" == 0 ]]
done
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.ad_placements')" == 29 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.adsense_placements WHERE enabled=0')" == 29 ]]
[[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_install.adsense_settings WHERE mode='off'")" == 1 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_install.ad_settings WHERE enabled=0 AND sales_enabled=0')" == 1 ]]
[[ "$(db_admin -Nse "SELECT COUNT(*) FROM wu_install.locations WHERE kind='district'")" == 18 ]]
(umask 022; printf '<!doctype html><html lang="pl"><main>Istniejąca strona testowa</main></html>\n' > "$release/public_html/index.html")

cat > "$release/warszawa-private/.env" <<ENV
APP_ENV=production
APP_DEBUG=false
APP_KEY=$app_key
APP_URL=$https/ogloszenia
DB_HOST=mysql
DB_DATABASE=wu_install
DB_USERNAME=portal
DB_PASSWORD=$app_password
SESSION_SECURE_COOKIE=true
PORTAL_REGISTRATION=true
PORTAL_SEARCH_METRICS=false
PORTAL_MAP_TILE_URL=https://map-test.invalid/{z}/{x}/{y}.png
PORTAL_TERMS_URL=$https/ogloszenia/warunki-testowe
PORTAL_TERMS_VERSION=ci-terms-1
PORTAL_PRIVACY_URL=$https/ogloszenia/prywatnosc-testowa
PORTAL_PRIVACY_VERSION=ci-privacy-1
MAIL_SCHEME=smtp
MAIL_HOST=smtp
MAIL_PORT=1025
MAIL_FROM_ADDRESS=portal@example.test
ENV
cat > "$release/warszawa-private/hosting-check.local.php" <<PHP
<?php
return [
    'token' => '$diagnostics_token',
    'portal_url' => 'https://127.0.0.1/ogloszenia',
    'ca_bundle' => '/tls/localhost.crt',
    'mysql' => ['host'=>'mysql','port'=>3306,'database'=>'wu_install','username'=>'portal','password'=>'$app_password'],
];
PHP
chmod 600 "$release/warszawa-private/.env" "$release/warszawa-private/hosting-check.local.php"
install -m 0644 "$release/diagnostics/hosting-check.php" "$release/public_html/ogloszenia/hosting-check.php"
install -m 0644 prototypes/concept-d/cards/mieszkanie.webp "$release/public_html/ogloszenia/media/mieszkanie_test.webp"
install -m 0644 prototypes/concept-d/cards/auto.webp "$release/public_html/ogloszenia/media/auto_test.webp"
install -m 0644 prototypes/concept-d/cards/elektryk.webp "$release/public_html/ogloszenia/media/elektryk_test.webp"
printf 'Test pliku zabronionego\n' > "$release/public_html/ogloszenia/media/blocked.php.webp"
printf 'Test pliku zabronionego\n' > "$release/public_html/ogloszenia/media/metadata.txt"
mkdir "$work/tls"
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj '/CN=localhost' \
  -addext 'subjectAltName=IP:127.0.0.1,DNS:localhost' \
  -keyout "$work/tls/localhost.key" -out "$work/tls/localhost.crt" >/dev/null 2>&1
chmod 755 "$work/tls"
chmod 644 "$work/tls/localhost.crt"
spki=$(openssl x509 -in "$work/tls/localhost.crt" -pubkey -noout | openssl pkey -pubin -outform DER | openssl dgst -sha256 -binary | openssl base64 -A)
echo '=== Independent Ostrołęka installation from the archive ==='
root_release="$work/hosting-ostroleka"
root_url="https://127.0.0.1:$root_port"
root_password_app=$(openssl rand -hex 18)
root_key="base64:$(openssl rand -base64 32)"
db_admin wu_ostroleka < "$release/sql/install-ostroleka.sql"
db_admin <<SQL
CREATE USER 'portal_ostroleka'@'%' IDENTIFIED BY '$root_password_app';
GRANT SELECT, INSERT, UPDATE, DELETE ON wu_ostroleka.* TO 'portal_ostroleka'@'%';
SQL
mkdir -p "$root_release/public_html"
cp -a "$release/warszawa-private" "$root_release/"
cp -a "$release/public_html/ogloszenia/." "$root_release/public_html/"
rm -f -- "$root_release/public_html/hosting-check.php" "$root_release/warszawa-private/hosting-check.local.php"
cat > "$root_release/warszawa-private/.env" <<ENV
APP_ENV=production
APP_DEBUG=false
APP_KEY=$root_key
APP_URL=$root_url
PORTAL_PROFILE=ostroleka
DB_HOST=mysql
DB_DATABASE=wu_ostroleka
DB_USERNAME=portal_ostroleka
DB_PASSWORD=$root_password_app
SESSION_SECURE_COOKIE=true
ENV
chmod 600 "$root_release/warszawa-private/.env"
docker run -d --name "$root_web" --network "$network" -p "127.0.0.1:$root_port:443" \
  -v "$root_release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null
ready=0
for attempt in {1..30}; do
  if curl -fsS --cacert "$work/tls/localhost.crt" -D "$work/root-headers" "$root_url/" -o "$work/root.html" 2>/dev/null; then ready=1; break; fi
  sleep 1
done
[[ "$ready" == 1 ]]
grep -q 'Ostrołęce' "$work/root.html"
grep -Fq "$root_url/build/assets/" "$work/root.html"
! grep -Eq 'Warszawa Usługi|/ogloszenia/build/|localhost:' "$work/root.html"
grep -Ei '^set-cookie: xostroleka_session=.*path=/;.*secure.*httponly.*samesite=lax' "$work/root-headers" >/dev/null
curl -fsSI --cacert "$work/tls/localhost.crt" "$root_url/assets/ostroleka/logo.svg" | grep -iq '^content-type: image/svg+xml'
curl -fsSI --cacert "$work/tls/localhost.crt" "$root_url/assets/ostroleka/river.webp" | grep -iq '^content-type: image/webp'
for path in .env vendor/autoload.php database/migrations storage/logs/portal.log cron-5min.php; do
  status=$(curl -sS --cacert "$work/tls/localhost.crt" -o /dev/null -w '%{http_code}' "$root_url/$path")
  [[ "$status" == 403 || "$status" == 404 ]]
done
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_ostroleka.users')" == 0 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu_ostroleka.listings')" == 0 ]]
[[ "$(db_admin -Nse 'SELECT profile_key FROM wu_ostroleka.portal_installation WHERE id=1')" == ostroleka ]]
[[ "$(db_admin -Nse 'SELECT profile_key FROM wu_install.portal_installation WHERE id=1')" == warszawa ]]
docker rm -fv "$root_web" >/dev/null

docker run -d --name "$mail" --network "$network" --network-alias smtp \
  -p "127.0.0.1:$mail_port:8025" axllent/mailpit:v1.30 >/dev/null
docker run -d --name "$web" --network "$network" -p "127.0.0.1:$http_port:80" -p "127.0.0.1:$https_port:443" \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null

ready=0
for attempt in {1..30}; do
  if curl -fsS "$http/ogloszenia/" -o "$work/home.html" 2>/dev/null; then ready=1; break; fi
  sleep 1
done
[[ "$ready" == 1 ]]
curl -fsS "$http/" | grep -q 'Istniejąca strona testowa'
curl -fsSI "$http/ogloszenia" | tr -d '\r' | grep -Fqi "Location: $http/ogloszenia/"
grep -q 'Czekamy na pierwsze ogłoszenia' "$work/home.html"
if grep -Eq 'Jasne mieszkanie na Powiślu|dane demonstracyjne|/ogloszenia/ogloszenia/|["/]/build/assets/' "$work/home.html"; then
  echo 'Unexpected sample data or invalid asset prefix in the installed portal.' >&2
  exit 1
fi
for path in .env vendor/autoload.php database/migrations config/app.php storage/logs/portal.log resources/ksef/fa3.xsd cron-5min.php hosting-check.php media/blocked.php.webp media/metadata.txt; do
  status=$(curl -sS -o /dev/null -w '%{http_code}' "$http/ogloszenia/$path")
  [[ "$status" == 403 || "$status" == 404 ]]
done
curl -fsSI "$http/ogloszenia/media/elektryk_test.webp" | tr -d '\r' | grep -iq '^content-type: image/webp$'
curl -fsSI --cacert "$work/tls/localhost.crt" "$https/ogloszenia/" | tr -d '\r' > "$work/headers"
grep -Ei '^set-cookie: warszawa_uslugi_session=.*path=/ogloszenia/.*secure.*httponly.*samesite=lax' "$work/headers" >/dev/null
if grep -Eiq '^set-cookie: XSRF-TOKEN=' "$work/headers"; then
  echo 'Unexpected shared CSRF cookie.' >&2
  exit 1
fi
grep -Eiq '^content-security-policy:' "$work/headers"
unauthorized=$(curl -sS --cacert "$work/tls/localhost.crt" -o /dev/null -w '%{http_code}' "$https/ogloszenia/hosting-check.php")
[[ "$unauthorized" == 401 ]]
curl -fsS --cacert "$work/tls/localhost.crt" --user "diag:$diagnostics_token" "$https/ogloszenia/hosting-check.php" > "$output/diagnostyka-lokalna.json"
python3 - "$output/diagnostyka-lokalna.json" <<'PY'
import json
from pathlib import Path
from sys import argv

data = json.loads(Path(argv[1]).read_text())
assert data["php"]["supported"]
assert all(data["extensions"].values())
assert all(data["images"][field] for field in ("gd_jpeg", "gd_png", "gd_webp", "exif_orientation"))
assert data["mysql"]["supported"]
assert all(v for k, v in data["filesystem"].items() if k != "open_basedir_enabled")
assert data["request"] == {"https": True, "under_ogloszenia": True, "directory_redirect": True}
print(f"Diagnostics checked PHP {data['php']['version']} and MySQL {data['mysql']['version']}.")
PY
docker exec "$web" rm -f /var/www/html/ogloszenia/hosting-check.php /var/www/warszawa-private/hosting-check.local.php
[[ "$(curl -sS --cacert "$work/tls/localhost.crt" -o /dev/null -w '%{http_code}' "$https/ogloszenia/hosting-check.php")" == 404 ]]
docker exec -u www-data "$web" php /var/www/html/ogloszenia/cron-5min.php

echo '=== Playwright on the installed archive ==='
export STAGE05_URL="$https/ogloszenia/" STAGE05_TLS_SPKI="$spki"
npx playwright test --config playwright.portal.config.js --grep-invert '@fixture|@accounts|@listings|@catalog|@communications|@companies|@jobs|@finance|@monetization|@adsense'

echo '=== Committed FULLTEXT projection in the isolated MySQL fixture ==='
db_admin wu_install <<'SQL'
INSERT INTO users (public_id, name, email, password, email_verified_at)
VALUES ('01JC3S7X0N6XBPACWDT14R6T96', 'Test integracji', 'portal-ci@example.test', 'fixture-inactive', UTC_TIMESTAMP());
INSERT INTO role_user (role_id, user_id)
SELECT r.id, u.id FROM roles r JOIN users u ON u.email='portal-ci@example.test' WHERE r.slug='administrator';
INSERT INTO listings (public_id, owner_id, category_id, location_id, title, description, status, published_at, price_grosze, cover_filename)
SELECT '01JC3S7X0N6XBPACWDT14R6T98', u.id, c.id, l.id, 'Testowa naprawa instalacji', 'Dane tylko w izolowanej bazie testowej', 'published', '2026-01-05 13:15:00', 125050, 'elektryk_test.webp'
FROM users u JOIN categories c ON c.slug='uslugi' JOIN locations l ON l.slug='mokotow'
WHERE u.email='portal-ci@example.test';
SQL
curl -fsS "$http/ogloszenia/szukaj?q=naprawa" -o "$work/search.html"
grep -q 'Testowa naprawa instalacji' "$work/search.html"
curl -fsS "$http/ogloszenia/oferta/01JC3S7X0N6XBPACWDT14R6T98" -o "$work/detail.html"
grep -q '1 250,50 zł' "$work/detail.html"
docker exec -u www-data "$web" php -r '
    $private = "/var/www/warszawa-private";
    require "$private/vendor/autoload.php";
    $app = require "$private/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $store = $app->make("session")->driver();
    $store->start();
    $user = App\Modules\Users\User::query()->where("email", "portal-ci@example.test")->firstOrFail();
    $user->forceFill(["two_factor_secret" => $app->make(App\Modules\Identity\Totp::class)->secret()])->save();
    Illuminate\Support\Facades\Auth::login($user);
    $store->put(["identity.version" => $user->auth_version, "identity.factor" => true, "identity.confirmed" => time()]);
    $store->save();
    $encrypter = $app->make("encrypter");
    $prefix = Illuminate\Cookie\CookieValuePrefix::create($store->getName(), $encrypter->getKey());
    echo $encrypter->encrypt($prefix.$store->getId(), false);
' > "$work/admin-session"
STAGE05_PHASE=fixture STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" \
  npx playwright test --config playwright.portal.config.js --grep '@fixture'
echo '=== Browser journeys with isolated real SMTP and first administrator ==='
installation_secret=$(openssl rand -hex 32)
printf '%s' "$installation_secret" > "$work/installation-secret"
printf '%s' "$installation_secret" | sha256sum | cut -d ' ' -f1 | docker exec -i -u www-data "$web" sh -ec 'umask 077; cat > /var/www/warszawa-private/storage/app/private/admin-install.sha256'
STAGE05_PHASE=accounts STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_INSTALLATION_SECRET_FILE="$work/installation-secret" npx playwright test --config playwright.portal.config.js --grep '@accounts'
echo '=== Listings browser workflows, uploads and moderation ==='
STAGE05_PHASE=listings STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" npx playwright test --config playwright.portal.config.js --grep '@listings'

echo '=== Concurrent publication attempts with one remaining slot ==='
db_admin wu_install <<'SQL'
CREATE TABLE ci_publication_policy (category_id bigint unsigned PRIMARY KEY, policy json NOT NULL);
INSERT INTO ci_publication_policy
SELECT r.category_id,r.policy FROM category_listing_rules r JOIN categories c ON c.id=r.category_id WHERE c.slug='uslugi';
UPDATE category_listing_rules r JOIN categories c ON c.id=r.category_id
SET r.policy=JSON_SET(r.policy,'$.active_limit',2) WHERE c.slug='uslugi';
INSERT INTO listings (public_id,owner_id,category_id,location_id,kind,title,description,status,moderation_status,progress,draft_data)
SELECT race.public_id, u.id,c.id,l.id,'service','','','approved','approved',9,
       JSON_OBJECT('kind','service','title',race.title,'description','Usługa serwisowa w Warszawie z indywidualnie uzgodnionym terminem.',
                   'category_id',c.id,'location_id',l.id,'price_mode','fixed','price_grosze',25000,'visibility','public',
                   'parameters',JSON_OBJECT('service_type','Serwis'),'variant','standard')
FROM users u JOIN categories c ON c.slug='uslugi' JOIN locations l ON l.slug='mokotow'
CROSS JOIN (SELECT '01JC3S7X0N6XBPACWDT14R6T93' public_id, 'Test równoległy A' title
            UNION ALL SELECT '01JC3S7X0N6XBPACWDT14R6T94', 'Test równoległy B') race
WHERE u.email='portal-ci@example.test';
SQL
attempt_publication() {
  docker exec -u www-data "$web" php -r '
    $private = "/var/www/warszawa-private";
    require "$private/vendor/autoload.php";
    $app = require "$private/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $listing = App\Modules\Listings\Listing::where("public_id", $argv[1])->firstOrFail();
    $owner = $listing->owner()->firstOrFail();
    try {
        $app->make(App\Modules\Listings\ListingLifecycle::class)->ownerAction($listing, $owner, "publish");
    } catch (Illuminate\Validation\ValidationException $error) {
        if (($error->errors()["publication"][0] ?? null) !== App\Modules\Listings\PublicationRules::label("limit")) {
            throw $error;
        }
    }
  ' -- "$1"
}
attempt_publication 01JC3S7X0N6XBPACWDT14R6T93 &
first_attempt=$!
attempt_publication 01JC3S7X0N6XBPACWDT14R6T94 &
second_attempt=$!
wait "$first_attempt"
wait "$second_attempt"
[[ "$(db_admin wu_install -Nse "SELECT COUNT(*) FROM listings WHERE public_id IN ('01JC3S7X0N6XBPACWDT14R6T93','01JC3S7X0N6XBPACWDT14R6T94') AND status='published'")" == 1 ]]
db_admin wu_install <<'SQL'
UPDATE category_listing_rules r JOIN ci_publication_policy p ON p.category_id=r.category_id SET r.policy=p.policy;
DROP TABLE ci_publication_policy;
SQL

echo '=== Expiration and worker with PCNTL disabled ==='
db_admin wu_install -e "UPDATE listings SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 MINUTE WHERE public_id='01JC3S7X0N6XBPACWDT14R6T98';"
docker exec -u www-data "$web" php -d disable_functions=pcntl_alarm,pcntl_signal,pcntl_async_signals /var/www/html/ogloszenia/cron-5min.php
[[ "$(db_admin -Nse "SELECT status FROM wu_install.listings WHERE public_id='01JC3S7X0N6XBPACWDT14R6T98'")" == expired ]]
echo '=== Catalog filters, map, saved searches and administration ==='
db_admin wu_install <<'SQL'
INSERT INTO listings (public_id,owner_id,category_id,location_id,kind,title,slug,description,price_grosze,status,published_at,expires_at,cover_filename,parameters)
SELECT fixture.public_id,u.id,c.id,l.id,fixture.kind,fixture.title,fixture.slug,fixture.description,fixture.price,
       'published',UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 30 DAY,
       CASE fixture.kind WHEN 'rent' THEN 'mieszkanie_test.webp' WHEN 'sell' THEN 'auto_test.webp' ELSE 'elektryk_test.webp' END,fixture.parameters
FROM users u
CROSS JOIN (
  SELECT '01JC3S7X0N6XBPACWDT14R6T84' public_id,'mieszkania-na-wynajem' category,'mokotow' place,'rent' kind,
         'Jasne mieszkanie 54 m² na Mokotowie' title,'jasne-mieszkanie-mokotow' slug,
         'Mieszkanie na wynajem w pobliżu metra. Salon, sypialnia i wyposażona kuchnia.' description,
         390000 price,JSON_OBJECT('area','54','rooms',2,'property_heating','city','balcony',true) parameters
  UNION ALL SELECT '01JC3S7X0N6XBPACWDT14R6T85','samochody-osobowe','piaseczno','sell',
        'Toyota Corolla E210 · 2021','toyota-corolla-2021','Auto hybrydowe od pierwszego właściciela, udokumentowany przegląd i przebieg pojazdu.',
        7950000,JSON_OBJECT('brand','toyota','model','corolla','generation','corolla-e21','year',2021,'fuel','hybrid','mileage',54800)
  UNION ALL SELECT '01JC3S7X0N6XBPACWDT14R6T86','samochody-osobowe','pruszkow','sell',
        'Volkswagen Golf VIII · 2022','volkswagen-golf-2022','Samochód z automatyczną skrzynią i wyposażeniem miejskim, udokumentowany przebieg.',
        8350000,JSON_OBJECT('brand','volkswagen','model','golf','generation','golf-8','year',2022)
  UNION ALL SELECT '01JC3S7X0N6XBPACWDT14R6T87','elektrycy','piaseczno','service',
        'Elektryk z dojazdem do Piaseczna','elektryk-dojazd-piaseczno','Naprawy instalacji i montaż oświetlenia na terenie Warszawy i Piaseczna.',
        25000,JSON_OBJECT('service_type','Elektryk','area',JSON_ARRAY('regional'),'transport',true,'service_billing','job')
) fixture
JOIN categories c ON c.slug=fixture.category JOIN locations l ON l.slug=fixture.place WHERE u.email='portal-ci@example.test';
INSERT INTO listings (public_id,owner_id,category_id,location_id,kind,title,description,status,moderation_status,progress,draft_data)
SELECT '01JC3S7X0N6XBPACWDT14R6T88',u.id,c.id,l.id,'service','','','approved','approved',9,
       JSON_OBJECT('category_id',c.id,'location_id',l.id,'kind','service','title','Elektryk na Woli po godzinach',
                   'description','Naprawy instalacji oraz podłączenie sprzętu z uzgodnieniem terminu na warszawskiej Woli.',
                   'price_mode','fixed','price_grosze',22000,'visibility','public',
                   'parameters',JSON_OBJECT('service_type','Elektryk'),'variant','standard')
FROM users u JOIN categories c ON c.slug='elektrycy' JOIN locations l ON l.slug='wola' WHERE u.email='portal-ci@example.test';
SQL
docker exec -u www-data "$web" php /var/www/html/ogloszenia/cron-5min.php

STAGE05_PHASE=catalog STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" npx playwright test --config playwright.portal.config.js --grep '@catalog'

echo '=== Isolated communication with two accounts, SMTP, moderation and private attachments ==='
STAGE05_PHASE=communications STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" npx playwright test --config playwright.portal.config.js --grep '@communications'

echo '=== Company directory end-to-end flows and accessibility ==='
STAGE05_PHASE=companies STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" npx playwright test --config playwright.portal.config.js --grep '@companies'

echo '=== Service request flows, private assets, concurrency and browser accessibility ==='
STAGE05_PHASE=jobs STAGE09_MAIL_CONTAINER="$mail" STAGE05_WEB_CONTAINER="$web" STAGE05_MAIL_URL="http://127.0.0.1:$mail_port" \
  STAGE05_FIXTURE_SESSION_FILE="$work/admin-session" npx playwright test --config playwright.portal.config.js --grep '@jobs'
node scripts/stage09-gallery.mjs "$output"

echo '=== Finance trial under Apache in an isolated test environment ==='
finance_port=${STAGE10_HTTPS_PORT:-4448}
finance_url="https://127.0.0.1:$finance_port/ogloszenia/"
finance_key=$(openssl rand -hex 32)
db_admin wu_finance_ui < "$release/sql/install.sql"
docker run -d --name "$finance_web" --network "$network" -p "127.0.0.1:$finance_port:443" \
  -e APP_ENV=testing -e APP_URL="${finance_url%/}" -e DB_DATABASE=wu_finance_ui \
  -e SESSION_DRIVER=portal-database -e FINANCE_MODE=AUTOMATED_TEST -e FINANCE_TEST_KEY="$finance_key" \
  -e PORTAL_ADVERTISING=true -e PORTAL_AD_SALES=true \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null
for attempt in {1..30}; do
  if curl -fsS --cacert "$work/tls/localhost.crt" "${finance_url}sklep" -o /dev/null; then break; fi
  sleep 1
done
docker cp tests-portal/fixtures/finance.php "$finance_web:/tmp/finance-fixture.php"
docker exec "$finance_web" chmod 644 /tmp/finance-fixture.php
docker exec -u www-data "$finance_web" php /tmp/finance-fixture.php seed > "$work/finance-sessions"
STAGE05_PHASE=finance STAGE05_URL="$finance_url" STAGE10_DISABLED_URL="$https/ogloszenia/" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" STAGE10_WEB_CONTAINER="$finance_web" STAGE10_TEST_KEY="$finance_key" STAGE10_SESSIONS="$work/finance-sessions" \
  npx playwright test --config playwright.portal.config.js --grep '@finance'
node scripts/stage10-gallery.mjs "$output"

echo '=== Monetization checkout, renewal, promotion and browser accessibility ==='
docker cp tests-portal/fixtures/monetization.php "$finance_web:/tmp/monetization-fixture.php"
docker exec "$finance_web" chmod 644 /tmp/monetization-fixture.php
docker exec -u www-data "$finance_web" php /tmp/monetization-fixture.php seed > "$work/monetization-targets"
STAGE05_PHASE=monetization STAGE05_URL="$finance_url" STAGE10_DISABLED_URL="$https/ogloszenia/" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" STAGE10_WEB_CONTAINER="$finance_web" STAGE10_TEST_KEY="$finance_key" STAGE10_SESSIONS="$work/finance-sessions" \
  STAGE11_TARGETS="$work/monetization-targets" STAGE11_OUTPUT_DIR="$output" npx playwright test --config playwright.portal.config.js --grep '@monetization'
node scripts/stage11-gallery.mjs "$output"

echo '=== Advertising checkout, competing reservations, delivery and browser accessibility ==='
docker cp tests-portal/fixtures/advertising.php "$finance_web:/tmp/advertising-fixture.php"
docker exec "$finance_web" chmod 644 /tmp/advertising-fixture.php
docker exec -u www-data "$finance_web" php /tmp/advertising-fixture.php seed > "$work/advertising-targets"
docker exec -u www-data "$finance_web" php /tmp/advertising-fixture.php sessions > "$work/advertising-sessions"
STAGE05_PHASE=advertising STAGE05_URL="$finance_url" STAGE10_DISABLED_URL="$https/ogloszenia/" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" STAGE10_WEB_CONTAINER="$finance_web" STAGE10_TEST_KEY="$finance_key" STAGE10_SESSIONS="$work/finance-sessions" \
  STAGE12_TARGETS="$work/advertising-targets" STAGE12_SESSIONS="$work/advertising-sessions" npx playwright test --config playwright.portal.config.js --grep '@advertising'
node scripts/stage12-gallery.mjs "$output"
docker rm -fv "$finance_web" >/dev/null

echo '=== AdSense consent, no-fill, privacy and performance with the installed archive ==='
sense_port=${STAGE13_HTTPS_PORT:-4450}
sense_url="https://127.0.0.1:$sense_port/ogloszenia/"
db_admin wu_adsense_ui < "$release/sql/install.sql"
docker run -d --name "$sense_web" --network "$network" -p "127.0.0.1:$sense_port:443" \
  -e APP_ENV=testing -e APP_URL="${sense_url%/}" -e DB_DATABASE=wu_adsense_ui \
  -e SESSION_DRIVER=portal-database -e PORTAL_ADSENSE_TEST=true \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null
curl -fsS --retry 10 --retry-all-errors --retry-delay 1 --cacert "$work/tls/localhost.crt" "$sense_url" -o /dev/null
docker cp tests-portal/fixtures/adsense.php "$sense_web:/tmp/adsense-fixture.php"
docker exec "$sense_web" chmod 644 /tmp/adsense-fixture.php
docker exec -u www-data "$sense_web" php /tmp/adsense-fixture.php seed
STAGE05_PHASE=adsense STAGE05_URL="$sense_url" STAGE13_WEB_CONTAINER="$sense_web" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" npx playwright test --config playwright.portal.config.js --grep '@adsense'
if [[ -f "$output/advertising-gallery/index.html" ]]; then
  cp -R "$output/advertising-gallery/." "$output/adsense-gallery/"
fi
python3 - "$output/adsense-gallery" <<'GALLERY'
from html import escape
from pathlib import Path
from sys import argv
gallery = Path(argv[1])
rows = ''.join(f'<li><a href="{escape(p.name)}">{escape(p.stem)}</a></li>' for p in sorted(gallery.glob('*.png')))
(gallery / 'index.html').write_text('<!doctype html><html lang="pl"><meta charset="utf-8"><title>Galeria Etapu 13</title><h1>Galeria Etapu 13</h1><ul>'+rows+'</ul>', encoding='utf-8')
GALLERY
docker rm -fv "$sense_web" >/dev/null

echo '=== Catalog performance with 10,000 and 100,000 synthetic offers ==='
php_in "$repo/portal" wu06_benchmark php artisan migrate --seed --force
php_in "$repo" wu06_benchmark php scripts/measure-search.php > "$output/benchmark.json"

echo '=== Messaging performance with 10,000 and 100,000 synthetic messages ==='
php_in "$repo/portal" wu07_benchmark php artisan migrate --seed --force
php_in "$repo" wu07_benchmark php scripts/measure-messaging.php > "$output/messaging-benchmark.json"

echo '=== Company directory performance with up to 100,000 companies ==='
php_in "$repo/portal" wu08_benchmark php artisan migrate --seed --force
php_in "$repo" wu08_benchmark php scripts/measure-companies.php > "$output/company-benchmark.json"

node --input-type=module - "$output/company-benchmark.json" <<'JS'
import { readFileSync } from 'node:fs';
const { results } = JSON.parse(readFileSync(process.argv[2], 'utf8'));
if (results.map(result => result.companies).join(',') !== '1000,10000,50000,100000'
    || results.some(result => result.parallel?.requests !== 4
        || Object.values(result.scenarios).some(scenario => scenario.samples < 20))) {
    throw new Error('Niekompletny benchmark katalogu firm.');
}
JS

echo '=== Service request performance up to 500,000 records ==='
php_in "$repo/portal" wu09_benchmark php artisan migrate --seed --force
php_in "$repo" wu09_benchmark php scripts/measure-service-requests.php > "$output/service-request-benchmark.json"


echo '=== Financial performance and concurrency up to 500,000 orders ==='
php_in "$repo/portal" wu10_benchmark php artisan migrate --seed --force
php_in "$repo" wu10_benchmark php scripts/measure-finance.php > "$output/finance-benchmark.json"

echo '=== Promotion and subscription performance ==='
php_in "$repo" wu10_benchmark php scripts/measure-monetization.php > "$output/monetization-benchmark.json"

echo '=== Advertising performance up to one million events ==='
php_in "$repo/portal" wu12_benchmark php artisan migrate --seed --force
php_in "$repo" wu12_benchmark php scripts/measure-advertising.php > "$output/advertising-benchmark.json"

echo '=== Central dashboard benchmark with both existing rollups ==='
php_in "$repo/portal" wu14_benchmark php artisan migrate --seed --force
php_in "$repo" wu14_benchmark php scripts/measure-admin.php > "$output/admin-benchmark.json"

source "$repo/scripts/stage14-ci-gallery.sh"

echo '=== Guest publication performance and concurrency at the acceptance scale ==='
php_in "$repo/portal" wu14_1_benchmark php artisan migrate --seed --force
php_in "$repo" wu14_1_benchmark php scripts/measure-guest-publications.php > "$output/guest-publication-benchmark.json"
source "$repo/scripts/stage14-1-ci.sh"

echo '=== Editorial CMS performance at the acceptance scale ==='
php_in "$repo/portal" wu15_benchmark php artisan migrate --seed --force
php_in "$repo" wu15_benchmark php scripts/measure-cms.php > "$output/cms-benchmark.json"
source "$repo/scripts/stage15-ci.sh"
