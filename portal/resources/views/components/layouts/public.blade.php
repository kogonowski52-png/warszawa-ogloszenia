@props(['title', 'canonical' => null])
<!doctype html>
<html lang="pl">
<head><x-layouts.head :title="$title" :canonical="$canonical" /></head>
<body class="public-body">
    <a class="skip" href="#tresc">Przejdź do treści</a>
    <x-site.header />
    <main id="tresc" tabindex="-1">
        {{ $slot }}
    </main>
    <x-site.footer />
</body>
</html>
