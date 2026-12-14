@props(['title', 'canonical' => null, 'private' => false, 'description' => null, 'image' => null, 'noindex' => false, 'ogTitle' => null, 'ogDescription' => null])
@php
    $visual = \App\Modules\Core\Appearance::get();
    $brand = $visual['brand_name'];
    $fallbackDescription = $visual['seo_description'] ?? config('portal.seo.description');
    $favicon = \App\Modules\Core\Appearance::mediaUrl($visual['favicon_media'] ?? null, 320);
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · {{ $brand }}</title>
<meta name="description" content="{{ $description ?? $fallbackDescription }}">
@if ($private || $noindex || ! config('portal.seo.index'))
    <meta name="robots" content="noindex, nofollow">
@endif
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $ogTitle ?? $title }} · {{ $brand }}">
    <meta property="og:description" content="{{ $ogDescription ?? $description ?? $fallbackDescription }}">
    @if($image)<meta property="og:image" content="{{ $image }}">@endif
@endif
<link rel="icon" href="{{ $favicon ?? asset($installation->favicon) }}" type="{{ $favicon ? 'image/webp' : 'image/svg+xml' }}">
<link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/manrope-latin.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
<link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/manrope-latin-ext.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
@if(request()->routeIs('home','cms.index','cms.show'))
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/warszawa-serif-latin.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/warszawa-serif-latin-ext.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
@endif
@vite(['resources/css/portal.css', 'resources/js/portal.js'])
@if($visual['colors'] !== [])
    <link rel="stylesheet" href="{{ request()->routeIs('admin.appearance.preview') ? route('admin.appearance.colors', request()->route('version')) : route('portal.theme') }}">
@endif
