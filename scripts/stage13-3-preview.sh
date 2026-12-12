#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
archive=${1:?Podaj ścieżkę do zweryfikowanej paczki AZ.pl}
origin=${PREMIUM_FINAL_ORIGIN:?Podaj origin właścicielskiego podglądu HTTPS}
port=${PREMIUM_FINAL_PORT:-3000}
if [[ ! "$origin" =~ ^https://[a-z0-9-]+(--|\.)preview\.chatgpt\.site$ || ! "$port" =~ ^[0-9]+$ ]]; then
    printf '%s\n' 'Użyj hosta z ustawień HTTP Preview oraz portu bez podkatalogu.' >&2
    exit 2
fi
if ss -H -ltn "( sport = :$port )" | grep -q .; then
    printf '%s\n' 'Na porcie działa już usługa. Zachowaj istniejący podgląd lub wybierz inny skonfigurowany port.' >&2
    exit 2
fi

work=$(mktemp -d "${PREMIUM_FINAL_WORK_DIR:-/workspace}/wu-premium-preview.XXXXXXXX")
name="wu-premium-$(basename "$work" | cut -d. -f2 | tr '[:upper:]' '[:lower:]')"
web="$name-web"
db="$name-db"
image=wu-stage03-php:verify
private="$work/release/warszawa-private"
trap 'result=$?; if ((result)); then docker rm -fv "$web" "$db" >/dev/null 2>&1 || true; docker network rm "$name" >/dev/null 2>&1 || true; printf "Dzienniki %s\n" "$work" >&2; fi' EXIT

mkdir "$work/release" "$work/tls"
unzip -q "$archive" -d "$work/release"
(cd "$work/release" && sha256sum --check --quiet SHA256SUMS)
test -f "$work/release/public_html/ogloszenia/build/manifest.json"
test ! -e "$work/release/public_html/ogloszenia/hot"
rm -f -- "$private/bootstrap/cache/config.php"

password=$(openssl rand -hex 24)
cat > "$work/mysql.env" <<ENV
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 24)
MYSQL_DATABASE=wu_premium_review
MYSQL_USER=portal
MYSQL_PASSWORD=$password
ENV
cat > "$private/.env" <<ENV
APP_NAME="Warszawa Usługi"
APP_ENV=local
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=$origin/ogloszenia
DB_HOST=mysql
DB_DATABASE=wu_premium_review
DB_USERNAME=portal
DB_PASSWORD=$password
SESSION_SECURE_COOKIE=true
PORTAL_DEMO=true
PORTAL_INDEX=false
PORTAL_ADVERTISING=true
PORTAL_AD_SALES=false
PORTAL_REGISTRATION=false
PORTAL_ADSENSE_TEST=false
PORTAL_ADSENSE_LIVE_APPROVED=false
FINANCE_MODE=DISABLED
FINANCE_LIVE_APPROVED=false
FINANCE_KSEF_PRODUCTION_APPROVED=false
ENV

host=${origin#https://}
awk -v host="$host" -v origin="$origin" '
    /<VirtualHost \*:80>/ { http = 1 }
    http && /^    ServerName / {
        http = 0
        print "    SetEnvIf Request_URI \"^/\" HTTPS=on"
        print "    RequestHeader set Host \"" host "\""
        print "    ServerName " origin ":443"
        print "    UseCanonicalName On"
        print "    RedirectMatch 302 \"^/(?:ogloszenia(?:/concept-d/?)?)?$\" \"" origin "/ogloszenia/\""
        next
    }
    { print }
' "$repo/deployment/apache/site.conf" > "$work/site.conf"
openssl req -x509 -newkey rsa:2048 -nodes -days 7 -subj '/CN=localhost' \
    -addext 'subjectAltName=IP:127.0.0.1,DNS:localhost' \
    -keyout "$work/tls/localhost.key" -out "$work/tls/localhost.crt" >/dev/null 2>&1

docker build -t "$image" "$repo/deployment/apache"
docker network create "$name" >/dev/null
docker run -d --restart unless-stopped --name "$db" --network "$name" --network-alias mysql --env-file "$work/mysql.env" \
    mysql:8.4 --skip-log-bin --character-set-server=utf8mb4 --collation-server=utf8mb4_0900_ai_ci >/dev/null
db_ready=0
for attempt in {1..60}; do
    if docker exec "$db" sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$MYSQL_USER" -Nse "SELECT 1"' >/dev/null 2>&1; then
        db_ready=1
        break
    fi
    sleep 1
done
[[ "$db_ready" == 1 ]]
docker exec -i "$db" sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$MYSQL_USER" "$MYSQL_DATABASE"' < "$work/release/sql/install.sql"
docker run --rm --network "$name" --user "$(id -u):$(id -g)" -v "$private:/app" \
    -v "$repo/prototypes:/prototypes:ro" -w /app "$image" php /prototypes/premium-2/demo/seed.php \
    > "$work/konta-testowe.txt" 2> "$work/seed.log"

docker run -d --restart unless-stopped --name "$web" --network "$name" -p "0.0.0.0:$port:80" -v "$work/release:/release:ro" \
    -v "$work/tls:/tls:ro" -v "$work/site.conf:/etc/apache2/sites-available/000-default.conf:ro" "$image" >/dev/null
curl -fsS --retry 8 --retry-all-errors --retry-delay 1 -H 'Host: codex-portals.api.openai.com' -H 'X-Forwarded-Proto: https' \
    "http://127.0.0.1:$port/ogloszenia/" -o "$work/home.html"
grep -q 'Mieszkanie z balkonem na Powiślu' "$work/home.html"
grep -q "$origin/ogloszenia/build/assets/" "$work/home.html"
printf 'Podgląd %s/ogloszenia/\nKonta w prywatnym pliku %s/konta-testowe.txt\nKontenery %s %s\n' "$origin" "$work" "$web" "$db"
