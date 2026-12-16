# Called by stage13.sh after the legacy browser journeys and CMS benchmark.
echo '=== CMS browser acceptance on clean Warsaw and Ostrołęka installations ==='
umask 077
db_admin <<'SQL'
CREATE DATABASE wu15_warszawa CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE wu15_ostroleka CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT SELECT, INSERT, UPDATE, DELETE ON wu15_warszawa.* TO 'portal'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON wu15_ostroleka.* TO 'portal_ostroleka'@'%';
SQL
db_admin wu15_warszawa < "$stage/sql/install.sql"
db_admin wu15_ostroleka < "$stage/sql/install-ostroleka.sql"
cms_finance_key=$(openssl rand -hex 32)
cms_test_env=(-e APP_ENV=testing -e PORTAL_DEMO=false -e SESSION_DRIVER=portal-database
  -e FINANCE_MODE=AUTOMATED_TEST -e FINANCE_TEST_KEY="$cms_finance_key"
  -e PORTAL_AD_SALES=true -e PORTAL_CMS_TEST_MAIL=true
  -e MAIL_MAILER=smtp -e MAIL_SCHEME=smtp -e MAIL_HOST=smtp -e MAIL_PORT=1025 -e MAIL_FROM_ADDRESS=portal@example.test)
docker rm -fv "$web" "$root_web" >/dev/null
docker run -d --name "$web" --network "$network" -p "127.0.0.1:$https_port:443" \
  "${cms_test_env[@]}" -e DB_DATABASE=wu15_warszawa \
  -v "$release:/release:ro" -v "$work/tls:/tls:ro" -v "$repo/tests-portal:/tests-portal:ro" "$image" >/dev/null
docker run -d --name "$root_web" --network "$network" -p "127.0.0.1:$root_port:443" \
  "${cms_test_env[@]}" -e DB_DATABASE=wu15_ostroleka \
  -v "$root_release:/release:ro" -v "$work/tls:/tls:ro" -v "$repo/tests-portal:/tests-portal:ro" "$image" >/dev/null
for target in "$https/ogloszenia/aktualnosci" "$root_url/aktualnosci"; do
  curl -fsS --retry 8 --retry-all-errors --retry-delay 1 --cacert "$work/tls/localhost.crt" "$target" -o /dev/null
done

cms_fixture() {
  local container=$1
  shift
  docker exec -u www-data -w /var/www/warszawa-private "$container" php /tests-portal/fixtures/cms.php "$@"
}
printf '[%s,%s]\n' "$(cms_fixture "$web" empty)" "$(cms_fixture "$root_web" empty)" > "$work/cms-empty.json"
cms_fixture "$web" seed /var/www/html/ogloszenia/assets/premium/panorama-mid.webp > "$work/cms-warszawa-private.json"
cms_fixture "$root_web" seed /var/www/html/assets/ostroleka/river.webp > "$work/cms-ostroleka-private.json"
STAGE15_GALLERY="$output/stage15-gallery" STAGE14_TLS_PIN="$spki" \
  STAGE15_WARSAW_URL="$https/ogloszenia/" STAGE15_OSTROLEKA_URL="$root_url/" \
  STAGE15_FIXTURE="$work/cms-warszawa-private.json" STAGE15_ROOT_FIXTURE="$work/cms-ostroleka-private.json" \
  STAGE15_EMPTY="$work/cms-empty.json" STAGE15_GUEST_RESULTS="$output/stage14-1-gallery/scenarios.json" \
  STAGE15_CONTAINER="$web" STAGE15_MAIL="http://127.0.0.1:$mail_port" \
  NODE_EXTRA_CA_CERTS="$work/tls/localhost.crt" \
  node scripts/stage15-e2e.mjs
