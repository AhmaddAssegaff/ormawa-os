<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>ORMAWAOS — Administrasi &amp; Arsip Ormawa</title>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
        <style>.material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light-surface-container-low text-light-on-surface font-body antialiased">
        <div class="min-h-screen flex flex-col">
            <header class="flex items-center justify-between px-gutter-xl py-gutter-md border-b border-light-outline-variant bg-light-surface-container-lowest">
                <div class="flex items-center gap-gutter-sm">
                    <div class="w-9 h-9 rounded bg-light-primary flex items-center justify-center"><span class="material-symbols-outlined text-[20px] text-light-on-primary" aria-hidden="true">account_tree</span></div>
                    <div class="flex flex-col"><span class="font-headline text-title-lg text-light-primary">ORMAWAOS</span><span class="font-mono text-mono-sm text-light-on-surface-variant">Administrasi &amp; Arsip Ormawa</span></div>
                </div>
                <a href="{{ route('login') }}" class="btn-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span><span>Masuk ke Workspace</span></a>
            </header>
            <main class="flex-1 flex items-center justify-center p-gutter-xl">
                <div class="max-w-2xl flex flex-col items-center text-center gap-gutter-lg">
                    <h1 class="font-headline text-display-lg text-light-on-surface text-balance">Satu workspace terpusat lintas periode kepengurusan.</h1>
                    <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">Kelola struktur divisi dinamis, jabatan fungsional, dan arsip LPJ maupun RAB dengan kontrol hak akses berjenjang serta serah terima jabatan tanpa kehilangan riwayat.</p>
                    <a href="{{ route('login') }}" class="btn-primary px-gutter-lg"><span>Masuk ke Workspace</span><span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span></a>
                    <p class="font-mono text-mono-sm text-light-on-surface-variant">Universitas Muhammadiyah Surakarta · 2026/2027</p>
                </div>
            </main>
        </div>
    </body>
</html>
