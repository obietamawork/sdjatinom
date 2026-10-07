<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $siteSettingsService = app(\App\Services\Settings\SiteSettingService::class);
        $siteName = $siteSettingsService->schoolName();
        $siteShortName = $siteSettingsService->schoolShortName();
        $rawPageTitle = trim($__env->yieldContent('title', $siteShortName));
        $pageTitle = trim(explode(' — ', $rawPageTitle, 2)[0]) ?: $siteShortName;
        $documentTitle = in_array(mb_strtolower($pageTitle), [mb_strtolower($siteName), mb_strtolower($siteShortName)], true)
            ? $siteShortName
            : $pageTitle.' | '.$siteShortName;
    @endphp

    {{-- Title --}}
    <title>{{ $documentTitle }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    {{-- Meta description --}}
    <meta name="description" content="@yield('meta_description', app(\App\Services\Settings\SiteSettingService::class)->getValue('meta_description', 'Situs resmi SD Negeri 1 Jatinom'))">
    <meta name="robots" content="@yield('robots', 'index,follow')">

    {{-- Canonical URL --}}
    <link rel="canonical" href="@yield('canonical', url()->current())">

    {{-- Open Graph --}}
    <meta property="og:title" content="{{ $documentTitle }}">
    <meta property="og:description" content="@yield('og_description', 'Situs resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('og_url', config('app.url'))">
    <meta property="og:image" content="{{ asset('images/logo-sdn1jatinom.jpeg') }}">
    <meta property="og:image:width" content="617">
    <meta property="og:image:height" content="736">
    <meta property="og:image:alt" content="Logo {{ $siteName }}">

    @vite(['resources/css/app.css', 'resources/css/public.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    {{-- Skip link for keyboard users --}}
    <a href="#main-content" class="skip-link">
        Langsung ke konten utama
    </a>

    {{-- Navbar --}}
    <x-public.navbar />

    {{-- Flash messages --}}
    <x-ui.flash-message />

    {{-- Main content --}}
    <main id="main-content">
        <div class="container">
            @yield('content')
        </div>
    </main>

    {{-- Footer --}}
    <x-public.footer />

    <x-public.school-chatbot />

    @stack('scripts')
</body>
</html>
