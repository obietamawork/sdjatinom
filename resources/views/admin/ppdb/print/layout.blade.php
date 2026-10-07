<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dokumen PPDB')</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111827; background: #fff; font: 12px/1.45 Arial, sans-serif; }
        .print-actions { max-width: 210mm; margin: 16px auto; display: flex; gap: 8px; }
        .print-actions button,.print-actions a { border: 1px solid #1b2440; padding: 9px 14px; color: #fff; background: #1b2440; text-decoration: none; font: inherit; cursor: pointer; }
        .sheet { max-width: 210mm; margin: 0 auto; }
        .letterhead { display: grid; grid-template-columns: 1fr auto; align-items: end; gap: 20px; padding-bottom: 12px; border-bottom: 3px solid #1b2440; }
        .letterhead h1 { margin: 0 0 3px; font-size: 19px; }
        .letterhead p { margin: 0; color: #4b5563; }
        .document-title { margin: 20px 0 14px; text-align: center; }
        .document-title h2 { margin: 0 0 3px; font-size: 16px; text-transform: uppercase; }
        .document-title p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th,td { padding: 7px 8px; border: 1px solid #9ca3af; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-weight: 700; }
        .details th { width: 32%; }
        .section-title { margin: 18px 0 7px; padding-left: 8px; border-left: 3px solid #b8362a; font-size: 13px; text-transform: uppercase; }
        .mono { font-family: Consolas, monospace; }
        .muted { color: #6b7280; }
        .footer-note { margin-top: 22px; padding-top: 8px; border-top: 1px solid #d1d5db; color: #6b7280; font-size: 10px; }
        @media print { .no-print { display: none !important; } .sheet { max-width: none; } }
    </style>
</head>
<body>
    <div class="print-actions no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        <a href="javascript:window.close()">Tutup</a>
    </div>
    <main class="sheet">
        <header class="letterhead">
            <div><h1>SD Negeri 1 Jatinom</h1><p>Dokumen resmi Penerimaan Peserta Didik Baru</p></div>
            <strong>PPDB</strong>
        </header>
        @yield('content')
        <p class="footer-note">Dokumen ini dicetak dari sistem administrasi SD Negeri 1 Jatinom pada {{ now()->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB.</p>
    </main>
</body>
</html>
