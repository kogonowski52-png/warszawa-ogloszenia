#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
lab=${STAGE14_LAB:?Podaj prywatny katalog z plikami warszawa.env i ostroleka.env}
network=${STAGE14_NETWORK:-wu14-lab}
image=${STAGE14_IMAGE:-wu-stage03-php:verify}
publish_origin=${STAGE14_ORIGIN:-}
public_network=${STAGE14_GATEWAY_NETWORK:-wu-cloud-preview-net}
database_host=${STAGE14_DB_HOST:-}
seed=${STAGE14_SEED:-0}

if [[ -n "$publish_origin" && ! "$publish_origin" =~ ^https://[a-z0-9-]+--preview\.chatgpt\.site$ ]]; then
    printf '%s\n' 'Użyj adresu HTTPS skonfigurowanego w podglądzie właściciela.' >&2
    exit 2
fi
if [[ -n "$publish_origin" && ! "$database_host" =~ ^[a-zA-Z0-9-]+$ ]]; then
    printf '%s\n' 'Ustaw STAGE14_DB_HOST na nazwę serwera bazy unikatową w obu sieciach Dockera.' >&2
    exit 2
fi

npm --prefix "$repo/portal" run build
for profile in warszawa ostroleka; do
    config="$lab/$profile.env"
    grep -Fxq "DB_DATABASE=wu14_$profile" "$config"
    grep -Fxq "PORTAL_PROFILE=$profile" "$config"
    grep -Fxq 'APP_ENV=local' "$config"
    release="$lab/smoke/$profile"
    private="$release/warszawa-private"
    path=
    port=4482
    if [[ "$profile" = warszawa ]]; then
        path=/ogloszenia
        port=4481
    fi
    public="$release/public_html$path"
    mkdir -p "$public/media" "$private/storage/"{app/private,framework/cache/data,framework/sessions,framework/views,logs}
    for folder in app bin bootstrap config database lang resources routes; do
        rm -rf -- "${private:?}/$folder"
        cp -a "$repo/portal/$folder" "$private/"
    done
    if [[ ! -f "$private/vendor/autoload.php" ]] || ! cmp -s "$repo/portal/composer.lock" "$private/composer.lock"; then
        rm -rf -- "${private:?}/vendor"
        cp -a "$repo/portal/vendor" "$private/"
    fi
    install -m 600 "$repo/portal/composer.json" "$repo/portal/composer.lock" "$repo/portal/artisan" "$private/"
    for folder in assets build; do
        rm -rf -- "${public:?}/$folder"
        cp -a "$repo/portal/public/$folder" "$public/"
    done
    install -m 644 "$repo/portal/public/.htaccess" "$repo/deployment/public/index.php" "$repo/deployment/public/cron-5min.php" "$public/"
    install -m 644 "$repo/portal/public/media/.htaccess" "$public/media/"
    find "$release/public_html" -type d -exec chmod 755 {} +
    find "$release/public_html" -type f -exec chmod 644 {} +
    rm -f -- "$private/bootstrap/cache/"*.php "$public/hot"
    install -m 600 "$config" "$private/.env"
    if [[ -n "$database_host" ]]; then
        sed -i "s/^DB_HOST=.*/DB_HOST=$database_host/" "$private/.env"
    fi
    cat >> "$private/.env" <<'ENV'

APP_DEBUG=false
PORTAL_DEMO=true
PORTAL_INDEX=false
PORTAL_REGISTRATION=false
PORTAL_ADVERTISING=true
PORTAL_AD_SALES=false
PORTAL_ADSENSE_TEST=false
PORTAL_ADSENSE_LIVE_APPROVED=false
FINANCE_MODE=DISABLED
FINANCE_LIVE_APPROVED=false
FINANCE_KSEF_PRODUCTION_APPROVED=false
ENV
    chmod -R o-rwx "$private"
    php_release() {
        docker run --rm --network "$network" --user "$(id -u):$(id -g)" -v "$private:/app" \
            -v "$repo/prototypes:/prototypes:ro" -w /app "$image" php "$@"
    }
    php_release artisan migrate --seed --force
    php_release artisan optimize:clear
    if [[ "$seed" = 1 && ! -f "$lab/konta-$profile.txt" ]]; then
        credentials=$(mktemp "$lab/konta-XXXXXXXX")
        if [[ "$profile" = warszawa ]]; then
            php_release /prototypes/premium-2/demo/seed.php > "$credentials"
        fi
        php_release /prototypes/premium-2/demo/stage14.php >> "$credentials"
        if [[ "$profile" = warszawa ]]; then
            php_release /prototypes/premium-2/demo/finance-stage14.php
        fi
        mv "$credentials" "$lab/konta-$profile.txt"
        php_release artisan portal:cron --probe
    fi

    smoke="wu14-$profile-smoke"
    if [[ "$(docker inspect -f '{{.Name}}' "$smoke" 2>/dev/null || true)" != "/$smoke" ]]; then
        docker run -d --restart unless-stopped --name "$smoke" --network "$network" -p "127.0.0.1:$port:443" \
            -v "$release:/release:ro" -v "$lab/tls:/tls:ro" "$image" >/dev/null
    else
        docker restart "$smoke" >/dev/null
    fi
    curl -fsS --retry 40 --retry-all-errors --retry-delay 1 --cacert "$lab/tls/localhost.crt" \
        "https://127.0.0.1:$port$path/" -o "$lab/$profile.html"
    grep -Fq "https://127.0.0.1:$port$path/build/assets/" "$lab/$profile.html"

    if [[ -n "$publish_origin" ]]; then
        backend="wu14-$profile-preview"
        host=${publish_origin#https://}
        awk -v host="$host" -v origin="$publish_origin" '
            /<VirtualHost \*:80>/ { http = 1 }
            http && /^    ServerName / {
                http = 0
                print "    SetEnvIf Request_URI \"^/\" HTTPS=on"
                print "    RequestHeader set Host \"" host "\""
                print "    ServerName " origin ":443"
                print "    UseCanonicalName On"
                next
            }
            { print }
        ' "$repo/deployment/apache/site.conf" > "$lab/$profile.conf"
        if ! docker inspect "$backend" >/dev/null 2>&1; then
            docker run -d --restart unless-stopped --name "$backend" --network "$network" -e APP_URL="$publish_origin$path" \
                -v "$release:/release:ro" -v "$lab/tls:/tls:ro" \
                -v "$lab/$profile.conf:/etc/apache2/sites-available/000-default.conf:ro" "$image" >/dev/null
            docker network connect "$public_network" "$backend"
        else
            docker restart "$backend" >/dev/null
        fi
        docker exec "$smoke" curl -fsS --noproxy "$backend" --retry 40 --retry-all-errors --retry-delay 1 "http://$backend$path/" -o /tmp/wu14-preview.html
        docker exec "$smoke" grep -Fq "$publish_origin$path/build/assets/" /tmp/wu14-preview.html
    fi
done
