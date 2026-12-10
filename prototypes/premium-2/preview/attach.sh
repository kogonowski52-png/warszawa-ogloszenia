#!/usr/bin/env bash
set -euo pipefail

site=$(realpath "$1")
case "$site" in
    /workspace/scratch/*/site.conf | /tmp/*/site.conf) ;;
    *) printf '%s\n' 'Podaj prywatny plik site.conf działającego podglądu Codex.' >&2; exit 2 ;;
esac
origin=$PREVIEW_ORIGIN
port=$PREVIEW_PORT
if [[ ! "$origin" =~ ^https://[a-z0-9-]+--preview\.chatgpt\.site$ ]] || [[ ! "$port" =~ ^[0-9]+$ ]]; then
    printf '%s\n' 'Podaj origin i port HTTPS Preview odczytane z ustawień Codex.' >&2
    exit 2
fi

gateway="wu-stage13-preview"
upstream="wu-premium-review"
network="wu-cloud-preview-net"
if ! docker inspect --format '{{range .NetworkSettings.Networks}}{{println .NetworkID}}{{end}}' "$upstream" |
    grep -Fxq "$(docker network inspect --format '{{.Id}}' "$network")"; then
    docker network connect "$network" "$upstream"
fi

if ! docker exec "$gateway" curl --noproxy "$upstream" -fsS "http://$upstream/ogloszenia/premium/a/" -o /dev/null; then
    printf '%s\n' 'Kontener koncepcji nie odpowiada.' >&2
    exit 1
fi

if ! grep -Fq 'ProxyPass /ogloszenia/premium/' "$site"; then
    backup=$(mktemp "$(dirname "$site")/site-before-premium.XXXXXXXX")
    temporary=$(mktemp "$(dirname "$site")/site-premium.XXXXXXXX")
    cp "$site" "$backup"
    trap 'result=$?; if ((result)); then cat "$backup" > "$site"; docker exec "$gateway" apache2ctl -k graceful; fi; rm -f "$temporary"' EXIT

    awk -v origin="$origin" -v upstream="$upstream" '
        /<VirtualHost \*:80>/ {
            print
            print "    ProxyRequests Off"
            print "    ProxyPass /ogloszenia/premium/ http://" upstream "/ogloszenia/premium/ connectiontimeout=3 timeout=20 retry=0"
            print "    ProxyPassReverse /ogloszenia/premium/ http://" upstream "/ogloszenia/premium/"
            print "    RedirectMatch 302 \"^/ogloszenia/premium$\" \"" origin "/ogloszenia/premium/\""
            next
        }
        { print }
    ' "$site" > "$temporary"
    docker exec "$gateway" a2enmod proxy proxy_http >/dev/null
    cat "$temporary" > "$site"
    docker exec "$gateway" apache2ctl -t
    docker exec "$gateway" apache2ctl -k graceful
fi

for route in /ogloszenia/ /ogloszenia/premium/ /ogloszenia/premium/a/ /ogloszenia/premium/b/szukaj /ogloszenia/premium/c/; do
    curl -fsS --retry 4 --retry-all-errors --retry-delay 1 "http://127.0.0.1:$port$route" -o /dev/null
done
printf '%s/ogloszenia/premium/\n' "$origin"
