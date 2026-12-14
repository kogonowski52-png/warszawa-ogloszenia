# Called by stage13.sh after the archive, installation tests and benchmarks.
echo '=== Browser gallery of both isolated Stage 14 profiles ==='
umask 077
db_admin -e 'CREATE DATABASE wu14_warszawa CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; CREATE DATABASE wu14_ostroleka CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;'
db_admin -e "GRANT SELECT, INSERT, UPDATE, DELETE ON wu14_warszawa.* TO 'portal'@'%';
  GRANT SELECT, INSERT, UPDATE, DELETE ON wu14_ostroleka.* TO 'portal_ostroleka'@'%';"
db_admin wu14_warszawa < "$stage/sql/install.sql"
db_admin wu14_ostroleka < "$stage/sql/install-ostroleka.sql"

demo_php() {
  local folder=$1 database=$2
  shift 2
  docker run --rm --network "$network" --user "$(id -u):$(id -g)" -v "$folder:/app" \
    -v "$repo/prototypes:/prototypes:ro" -w /app \
    -e APP_ENV=local -e DB_DATABASE="$database" -e PORTAL_DEMO=true -e PORTAL_ADVERTISING=true \
    "$image" php "$@"
}
demo_php "$release/warszawa-private" wu14_warszawa /prototypes/premium-2/demo/seed.php > "$work/accounts-warsaw"
demo_php "$release/warszawa-private" wu14_warszawa /prototypes/premium-2/demo/stage14.php >> "$work/accounts-warsaw"
demo_php "$release/warszawa-private" wu14_warszawa /prototypes/premium-2/demo/finance-stage14.php
demo_php "$root_release/warszawa-private" wu14_ostroleka /prototypes/premium-2/demo/stage14.php > "$work/accounts-ostroleka"
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu14_warszawa.listings WHERE status="published"')" == 500 ]]
[[ "$(db_admin -Nse 'SELECT COUNT(*) FROM wu14_ostroleka.listings WHERE status="published"')" == 4 ]]

docker rm -fv "$web" >/dev/null
docker run -d --name "$web" --network "$network" -p "127.0.0.1:$https_port:443" \
  -e APP_ENV=local -e DB_DATABASE=wu14_warszawa -e PORTAL_DEMO=true -e PORTAL_ADVERTISING=true -e PORTAL_REGISTRATION=false \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" -v "$repo/tests-portal:/tests-portal:ro" "$image" >/dev/null
docker run -d --name "$root_web" --network "$network" -p "127.0.0.1:$root_port:443" \
  -e APP_ENV=local -e DB_DATABASE=wu14_ostroleka -e PORTAL_DEMO=true \
  -v "$root_release:/release:ro" -v "$work/tls:/tls:ro" "$image" >/dev/null
for target in "$https/ogloszenia/" "$root_url/"; do
  curl -fsS --retry 8 --retry-all-errors --retry-delay 1 --cacert "$work/tls/localhost.crt" "$target" -o /dev/null
done
STAGE14_GALLERY="$output/stage14-gallery" STAGE14_TLS_PIN="$spki" \
  STAGE14_WARSAW_URL="$https/ogloszenia/" STAGE14_OSTROLEKA_URL="$root_url/" \
  STAGE14_WARSAW_ACCOUNTS="$work/accounts-warsaw" STAGE14_OSTROLEKA_ACCOUNTS="$work/accounts-ostroleka" \
  node scripts/stage14-gallery.mjs

echo '=== Stage 14 FIX browser workflows, access control and screenshots ==='
# The gallery uses the isolated demo mailer. The disposable acceptance web instance uses Mailpit.
docker rm -fv "$web" >/dev/null
docker run -d --name "$web" --network "$network" -p "127.0.0.1:$https_port:443" \
  -e APP_ENV=local -e DB_DATABASE=wu14_warszawa -e PORTAL_DEMO=false -e PORTAL_ADVERTISING=true -e PORTAL_REGISTRATION=false \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" -v "$repo/tests-portal:/tests-portal:ro" "$image" >/dev/null
curl -fsS --retry 8 --retry-all-errors --retry-delay 1 --cacert "$work/tls/localhost.crt" "$https/ogloszenia/" -o /dev/null
docker exec -e PORTAL_DEMO=true -u www-data -w /var/www/warszawa-private "$web" php /tests-portal/fixtures/admin-fix.php seed > "$work/admin-fix-private.json"
STAGE14_FIX_GALLERY="$output/stage14-fix-gallery" STAGE14_TLS_PIN="$spki" \
  STAGE14_WARSAW_URL="$https/ogloszenia/" STAGE14_OSTROLEKA_URL="$root_url/" \
  STAGE14_FIX_FIXTURE="$work/admin-fix-private.json" STAGE14_FIX_CONTAINER="$web" \
  STAGE14_FIX_MAIL="http://127.0.0.1:$mail_port" node scripts/stage14-fix-e2e.mjs
