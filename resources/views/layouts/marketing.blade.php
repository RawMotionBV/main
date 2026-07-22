<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $pageTitle = trim($__env->yieldContent('title')) ?: config('app.name');
            $metaDescription = trim($__env->yieldContent('meta_description'));
            $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
            $ogTitle = trim($__env->yieldContent('og_title')) ?: $pageTitle;
            $ogDescription = trim($__env->yieldContent('og_description')) ?: $metaDescription;
        @endphp

        <title>{{ $pageTitle }}</title>
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        <link rel="canonical" href="{{ $canonical }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $ogTitle }}">
        @if ($ogDescription !== '')
            <meta property="og:description" content="{{ $ogDescription }}">
        @endif
        <meta property="og:url" content="{{ $canonical }}">

        @stack('head')

        <x-gc-favicon />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600|jetbrains-mono:400,500|rajdhani:500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="gc-body min-h-screen">
        <a href="#main-content" class="gc-skip-link">
            Skip to main content
        </a>

        <x-public-header />

        <main id="main-content">
            @yield('content')
        </main>

        <x-public-footer />
    </body>
</html>
