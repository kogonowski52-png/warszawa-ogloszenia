#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
origin=${STAGE15_PREVIEW_ORIGIN:?Ustaw właścicielski adres HTTPS panelu Cloud.}
origin=${origin%/}
port=${STAGE15_PREVIEW_PORT:-3000}
lab=${STAGE15_PREVIEW_DIR:-"$repo/.stage15-preview"}
image=wu-stage03-php:verify
back=wu15-preview-back
front=wu15-preview-front
db=wu15-preview-db
mail=wu15-preview-mail
gateway=wu15-preview-gateway
[[ "$origin" =~ ^https://[a-z0-9-]+--preview\.chatgpt\.site$ && "$port" =~ ^[0-9]{4,5}$ ]] || exit 2
if [[ ! -f "$repo/portal/vendor/autoload.php" ]]; then
    printf '%s\n' 'Najpierw zainstaluj zależności zgodnie z docs/STAGE15_PREVIEW.md.' >&2
    exit 2
fi
mkdir -p "$lab/tls"
chmod 700 "$lab" "$lab/tls"
exec 9>"$lab/start.lock"
flock -xn 9
for network in "$back" "$front"; do
    docker network inspect "$network" >/dev/null 2>&1 || docker network create "$network" >/dev/null
done

if [[ ! -s "$lab/mysql.env" ]]; then
    printf 'MYSQL_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 24)" > "$lab/mysql.env"
fi
if ! docker inspect "$db" >/dev/null 2>&1; then
    docker run -d --name "$db" --restart unless-stopped --network "$back" --env-file "$lab/mysql.env" \
      mysql:8.4 --character-set-server=utf8mb4 --collation-server=utf8mb4_0900_ai_ci >/dev/null
fi
sql() {
    docker exec -i "$db" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot --default-character-set=utf8mb4 "$@"' -- "$@"
}
for attempt in {1..45}; do
    if sql -Nse 'SELECT 1' >/dev/null 2>&1; then break; fi
    sleep 1
done
sql -Nse 'SELECT VERSION()'
if ! docker inspect "$mail" >/dev/null 2>&1; then
    docker run -d --name "$mail" --restart unless-stopped --network "$back" axllent/mailpit:v1.30 >/dev/null
fi
if [[ ! -s "$lab/tls/localhost.crt" ]]; then
    openssl req -x509 -nodes -newkey rsa:2048 -days 90 -subj '/CN=localhost' \
        -addext 'subjectAltName=IP:127.0.0.1,DNS:localhost' \
        -keyout "$lab/tls/localhost.key" -out "$lab/tls/localhost.crt" >/dev/null 2>&1
fi

for profile in warszawa ostroleka; do
    scope=/ogloszenia
    local_port=4481
    if [[ "$profile" = ostroleka ]]; then scope=; local_port=4482; fi
    config="$lab/$profile.env"
    if [[ ! -s "$config" ]]; then
        password=$(openssl rand -hex 24)
        cat > "$config" <<ENV
APP_ENV=local
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://127.0.0.1:$local_port$scope
PORTAL_PROFILE=$profile
DB_HOST=$db
DB_DATABASE=wu14_$profile
DB_USERNAME=wu15_$profile
DB_PASSWORD=$password
SESSION_SECURE_COOKIE=true
PORTAL_CMS_TEST_MAIL=false
PORTAL_SEARCH_METRICS=false
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=$mail
MAIL_PORT=1025
MAIL_FROM_ADDRESS=portal@example.test
ENV
    fi
    password=$(sed -n 's/^DB_PASSWORD=//p' "$config")
    [[ "$password" =~ ^[a-f0-9]{48}$ ]] || exit 2
    sql <<SQL
CREATE DATABASE IF NOT EXISTS wu14_$profile CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER IF NOT EXISTS 'wu15_$profile'@'%' IDENTIFIED BY '$password';
GRANT ALL ON wu14_$profile.* TO 'wu15_$profile'@'%';
SQL
done

STAGE14_LAB="$lab" STAGE14_NETWORK="$back" STAGE14_IMAGE="$image" STAGE14_SEED=1 \
    STAGE14_ORIGIN="$origin" STAGE14_GATEWAY_NETWORK="$front" STAGE14_DB_HOST="$db" \
    bash "$repo/scripts/stage14-preview.sh"

for profile in warszawa ostroleka; do
    if [[ -s "$lab/konta-cms-$profile.txt" ]]; then continue; fi
    release="$lab/smoke/$profile"
    public="$release/public_html"
    if [[ "$profile" == warszawa ]]; then public="$public/ogloszenia"; fi
    credentials=$(mktemp "$lab/redakcja-XXXXXXXX")
    docker run --rm --network "$back" --user "$(id -u):$(id -g)" -v "$release/warszawa-private:/app" \
        -v "$public/assets:/assets:ro" -v "$repo/prototypes:/prototypes:ro" -w /app "$image" \
        php /prototypes/premium-2/demo/stage15.php /assets > "$credentials"
    mv "$credentials" "$lab/konta-cms-$profile.txt"
    docker restart "wu14-$profile-preview" >/dev/null
done

cat > "$lab/proxy.conf" <<APACHE
<VirtualHost *:80>
    ServerName ${origin#https://}
    ProxyRequests Off
    ProxyPreserveHost On
    RequestHeader set X-Forwarded-Proto https
    RewriteEngine On
    RewriteCond %{REQUEST_URI} ^/ogloszenia$
    RewriteRule ^ $origin/ogloszenia/ [R=308,L]
    ProxyPass /ogloszenia/ http://wu14-warszawa-preview/ogloszenia/ timeout=20
    ProxyPassReverse /ogloszenia/ http://wu14-warszawa-preview/ogloszenia/
    ProxyPass / http://wu14-ostroleka-preview/ timeout=20
    ProxyPassReverse / http://wu14-ostroleka-preview/
</VirtualHost>
APACHE
if docker inspect "$gateway" >/dev/null 2>&1; then
    docker rm -f "$gateway" >/dev/null
fi
docker run -d --name "$gateway" --restart unless-stopped --network "$front" -p "0.0.0.0:$port:80" \
    -v "$lab/proxy.conf:/etc/apache2/sites-available/000-default.conf:ro" "$image" \
    sh -ec 'a2enmod proxy proxy_http >/dev/null; exec apache2-foreground' >/dev/null

for prefix in '' /ogloszenia; do
    curl -fsS --noproxy '*' --retry 30 --retry-all-errors --retry-delay 1 -H "Host: ${origin#https://}" \
        "http://127.0.0.1:$port$prefix/aktualnosci" -o "$lab/aktualnosci${prefix//\//-}.html"
    grep -Fq "$origin$prefix/build/assets/" "$lab/aktualnosci${prefix//\//-}.html"
    grep -Fq 'Materiał demonstracyjny' "$lab/aktualnosci${prefix//\//-}.html"
    printf '%s\n' "$origin$prefix/aktualnosci"
done
status=$(curl -sS --noproxy '*' -H "Host: ${origin#https://}" -o /dev/null -w '%{http_code} %{redirect_url}' \
    "http://127.0.0.1:$port/ogloszenia")
[[ "$status" == "308 $origin/ogloszenia/" ]]
