# Called by stage13.sh after earlier end-to-end workflows.
echo '=== Guest publication browser acceptance on both installation profiles ==='
db_admin -e 'CREATE DATABASE wu14_1_warszawa CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
  CREATE DATABASE wu14_1_ostroleka CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_admin -e "GRANT SELECT, INSERT, UPDATE, DELETE ON wu14_1_warszawa.* TO 'portal'@'%';
  GRANT SELECT, INSERT, UPDATE, DELETE ON wu14_1_ostroleka.* TO 'portal_ostroleka'@'%';"
db_admin wu14_1_warszawa < "$stage/sql/install.sql"
db_admin wu14_1_ostroleka < "$stage/sql/install-ostroleka.sql"
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu14_1_warszawa.guest_publication_owners')" == 0 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu14_1_ostroleka.service_requests')" == 0 ]]

guest_finance_key=$(openssl rand -hex 32)
docker rm -fv "$web" "$root_web" >/dev/null
docker run -d --name "$web" --network "$network" -p "127.0.0.1:$https_port:443" \
  -e APP_ENV=testing -e DB_DATABASE=wu14_1_warszawa -e PORTAL_DEMO=false -e PORTAL_REGISTRATION=true \
  -e PORTAL_TERMS_URL="$https/ogloszenia/bez-konta/zasady" -e PORTAL_TERMS_VERSION=test-14-1 \
  -e PORTAL_PRIVACY_URL="$https/ogloszenia/prywatnosc" -e PORTAL_PRIVACY_VERSION=test-14-1 \
  -e SESSION_DRIVER=portal-database -e FINANCE_MODE=AUTOMATED_TEST -e FINANCE_TEST_KEY="$guest_finance_key" \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" -v "$repo/tests-portal:/tests-portal:ro" "$image" >/dev/null
docker run -d --name "$root_web" --network "$network" -p "127.0.0.1:$root_port:443" \
  -e APP_ENV=local -e DB_DATABASE=wu14_1_ostroleka -e PORTAL_DEMO=false \
  -v "$root_release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null
for target in "$https/ogloszenia/" "$root_url/"; do
  curl -fsS --retry 8 --retry-all-errors --retry-delay 1 --cacert "$work/tls/localhost.crt" "$target" -o /dev/null
done
docker exec -u www-data -w /var/www/warszawa-private "$web" php /tests-portal/fixtures/guest-publications.php seed > "$work/guests-private.json"
STAGE14_1_GALLERY="$output/stage14-1-gallery" STAGE14_TLS_PIN="$spki" \
  STAGE14_1_WARSAW_URL="$https/ogloszenia/" STAGE14_1_OSTROLEKA_URL="$root_url/" \
  STAGE14_1_FIXTURE="$work/guests-private.json" STAGE14_1_CONTAINER="$web" STAGE14_1_MAIL="http://127.0.0.1:$mail_port" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" \
  node scripts/stage14-1-e2e.mjs
node --input-type=module - "$output/stage14-1-gallery/scenarios.json" <<'JS'
import { readFileSync } from 'node:fs';
const result = JSON.parse(readFileSync(process.argv[2], 'utf8'));
for (let index = 1; index <= 28; index++) {
    if (!result[String(index).padStart(2, '0')]) throw new Error('Brak dowodu scenariusza ' + index);
}
JS
