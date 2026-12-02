@props(['title', 'canonical' => null, 'private' => false])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · {{ config('app.name') }}</title>
<meta name="description" content="{{ config('portal.seo.description') }}">
@if ($private || ! config('portal.seo.index'))
    <meta name="robots" content="noindex, nofollow">
@endif
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
@endif
<link rel="icon" href="{{ asset(config('portal.logo_asset')) }}" type="image/svg+xml">
@vite(['resources/css/portal.css', 'resources/js/portal.js'])
