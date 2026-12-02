@props(['title', 'canonical' => null, 'private' => false, 'description' => null, 'image' => null, 'noindex' => false])
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · {{ config('app.name') }}</title>
<meta name="description" content="{{ $description ?? config('portal.seo.description') }}">
@if ($private || $noindex || ! config('portal.seo.index'))
    <meta name="robots" content="noindex, nofollow">
@endif
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }} · {{ config('app.name') }}">
    <meta property="og:description" content="{{ $description ?? config('portal.seo.description') }}">
    @if($image)<meta property="og:image" content="{{ $image }}">@endif
@endif
<link rel="icon" href="{{ asset(config('portal.logo_asset')) }}" type="image/svg+xml">
@vite(['resources/css/portal.css', 'resources/js/portal.js'])
