@props(['title', 'canonical' => null, 'description' => null, 'image' => null, 'noindex' => false, 'bodyClass' => '', 'ogTitle' => null, 'ogDescription' => null])
<!doctype html>
<html lang="pl">
<head><x-layouts.head :title="$title" :canonical="$canonical" :description="$description" :image="$image" :noindex="$noindex" :og-title="$ogTitle" :og-description="$ogDescription" /></head>
<body @class(['public-body', 'portal-premium', $bodyClass])>
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <x-site.header />
    <main id="tresc" tabindex="-1">
        {{ $slot }}
    </main>
    <x-site.footer />
</body>
</html>
