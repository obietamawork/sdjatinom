<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('code') | SDN 1 Jatinom</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <style>
        :root{color-scheme:light;--ink:#17233f;--red:#a62b32;--paper:#f5f1e8;--raised:#fffdf7;--rule:#c9c2b3}
        *{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font-family:Arial,sans-serif;line-height:1.6}
        main{min-height:100vh;display:grid;place-items:center;padding:1.5rem}.error-card{width:min(100%,42rem);background:var(--raised);border:1px solid var(--rule);border-top:4px solid var(--red);padding:clamp(1.5rem,5vw,3.5rem)}
        .brand{display:flex;align-items:center;gap:.75rem;margin-bottom:2rem;font-weight:700}.brand img{width:42px;height:auto}.code{font-size:.85rem;letter-spacing:.12em;text-transform:uppercase;color:var(--red);font-weight:700}
        h1{font-family:Georgia,serif;font-size:clamp(2rem,6vw,3.5rem);line-height:1.1;margin:.4rem 0 1rem}p{max-width:36rem}.actions{display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.75rem}a{display:inline-block;padding:.65rem 1rem;border:1px solid var(--ink);color:var(--ink);text-decoration:none;font-weight:700}a.primary{background:var(--red);border-color:var(--red);color:#fff}a:focus-visible{outline:3px solid #d4a72c;outline-offset:3px}
    </style>
</head>
<body>
<main>
    <section class="error-card" aria-labelledby="error-title">
        <div class="brand"><img src="{{ asset('images/logo-sdn1jatinom.jpeg') }}" alt=""><span>SD Negeri 1 Jatinom</span></div>
        <div class="code">Kode @yield('code')</div>
        <h1 id="error-title">@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="primary" href="{{ route('home') }}">Kembali ke Beranda</a>
            <a href="{{ route('contact.index') }}">Buka Kontak</a>
        </div>
    </section>
</main>
</body>
</html>
