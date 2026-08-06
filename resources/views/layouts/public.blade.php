<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Title --}}
    <title>@yield('title', config('app.name', 'SD Negeri 1 Jatinom'))</title>

    {{-- Meta description --}}
    <meta name="description" content="@yield('meta_description', app(\App\Services\Settings\SiteSettingService::class)->getValue('meta_description', 'Situs resmi SD Negeri 1 Jatinom'))">

    {{-- Canonical URL --}}
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif

    {{-- Open Graph --}}
    <meta property="og:title" content="@yield('og_title', config('app.name', 'SD Negeri 1 Jatinom'))">
    <meta property="og:description" content="@yield('og_description', 'Situs resmi SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri')">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('og_url', config('app.url'))">
    {{-- Do not add og:image without a valid image --}}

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
