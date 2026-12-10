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
<link rel="icon" href="{{ asset('assets/premium/mark.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/manrope-latin.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
<link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/manrope-latin-ext.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
@if(request()->routeIs('home'))
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/warszawa-serif-latin.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
    <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/fonts/warszawa-serif-latin-ext.woff2') }}" as="font" type="font/woff2" crossorigin="anonymous">
@endif
@vite(['resources/css/portal.css', 'resources/js/portal.js'])
