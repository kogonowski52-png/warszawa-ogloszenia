#!/usr/bin/env bash
set -euo pipefail

repo=$(git rev-parse --show-toplevel)
review="$repo/prototypes/premium-2"
release=$(realpath -m "$1")
case "$release" in
    /workspace/scratch/*/release | /tmp/*/release) ;;
    *) printf '%s\n' 'Użyj osobnego katalogu scratch zakończonego przez /release.' >&2; exit 2 ;;
esac
private="$release/warszawa-private"
public="$release/public_html/ogloszenia"
if [[ -e "$private" ]] || [[ -e "$public" ]]; then
    printf '%s\n' 'Złóż podgląd w nowym katalogu, aby zachować istniejące dane.' >&2
    exit 2
fi

test -r "$repo/portal/public/build/manifest.json"
test -r "$repo/portal/vendor/autoload.php"
mkdir -p "$public/premium" "$private/premium"
cp -R "$repo"/portal/{app,bootstrap,config,database,lang,resources,routes,vendor} "$private/"
cp "$repo"/portal/{artisan,composer.json,composer.lock} "$private/"
mkdir -p "$private"/storage/{app/private,framework/{cache,views,sessions},logs}
find "$private/bootstrap/cache" -maxdepth 1 -type f -name '*.php' -delete
cp -R "$review"/preview/{bootstrap.php,views} "$private/premium/"
for layout in public admin; do
    sed -i "/^<body/a\\    @include('premium::demo-marker')" "$private/resources/views/components/layouts/$layout.blade.php"
done
cp -R "$repo"/portal/public/{assets,build,media} "$public/"
cp "$review"/public/index.html "$public/premium/"
cp -R "$review"/public/design "$public/premium/"
cp "$repo"/prototypes/shared/fonts/playfair-display-{latin,latin-ext}.woff2 "$public/premium/design/"
cp "$repo"/prototypes/shared/fonts/manrope-{latin,latin-ext}.woff2 "$public/premium/design/"

cat > "$public/premium/.htaccess" <<'APACHE'
Options -Indexes
DirectoryIndex index.html
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set Content-Security-Policy "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'"
    Header always set X-Robots-Tag "noindex, nofollow"
</IfModule>
APACHE
for variant in a b c; do
    mount="$public/premium/$variant"
    mkdir -p "$mount"
    cp "$review/preview/index.php" "$mount/index.php"
    cp "$repo/portal/public/.htaccess" "$mount/.htaccess"
    printf '\nRewriteBase /ogloszenia/premium/%s/\n' "$variant" >> "$mount/.htaccess"
    for assets in assets build media; do
        ln -s "../../$assets" "$mount/$assets"
    done
    ln -s ../design "$mount/design"
done
find "$release/public_html" -type d -exec chmod 755 {} +
find "$release/public_html" -type f -exec chmod 644 {} +
