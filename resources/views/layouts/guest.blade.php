<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'ORMAWAOS') }}</title>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
        <style>.material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; } [hidden] { display: none !important; }</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light-surface-container-low text-light-on-surface font-body antialiased">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <section class="hidden lg:col-span-5 lg:flex bg-light-primary text-light-on-primary p-gutter-xl flex-col justify-between gap-gutter-xl">
                <div class="flex items-center gap-gutter-sm">
                    <div class="w-9 h-9 rounded bg-light-primary-container flex items-center justify-center border border-light-on-primary-container/30">
                        <span class="material-symbols-outlined text-[20px] text-light-on-primary-container" aria-hidden="true">account_tree</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-headline text-title-lg text-light-on-primary">ORMAWAOS</span>
                        <span class="font-mono text-mono-sm text-light-on-primary-container">Administrasi &amp; Arsip Ormawa</span>
                    </div>
                </div>
                <div class="flex flex-col gap-gutter-lg max-w-md">
                    <h1 class="font-headline text-display-lg text-light-on-primary text-balance">Satu workspace terpusat lintas periode kepengurusan.</h1>
                    <p class="font-body text-body-lg text-light-on-primary-container text-pretty">Kelola struktur divisi dinamis, jabatan fungsional, dan arsip LPJ maupun RAB dengan kontrol hak akses berjenjang serta serah terima jabatan tanpa kehilangan riwayat.</p>
                    <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-light-on-primary-container/20">
                        <div class="flex items-center gap-gutter-sm">
                            <span class="material-symbols-outlined text-[18px] text-light-secondary-container" aria-hidden="true">verified_user</span>
                            <span class="font-body text-body-md text-light-on-primary">Arsip periode lampau terkunci otomatis (Read-Only)</span>
                        </div>
                        <div class="flex items-center gap-gutter-sm">
                            <span class="material-symbols-outlined text-[18px] text-light-secondary-container" aria-hidden="true">folder_open</span>
                            <span class="font-body text-body-md text-light-on-primary">Visibilitas dokumen Umum, Khusus Grup, dan Terbatas</span>
                        </div>
                        <div class="flex items-center gap-gutter-sm">
                            <span class="material-symbols-outlined text-[18px] text-light-secondary-container" aria-hidden="true">domain_add</span>
                            <span class="font-body text-body-md text-light-on-primary">Pemisahan keanggotaan dan jabatan fungsional</span>
                        </div>
                    </div>
                </div>
                <p class="font-mono text-mono-sm text-light-on-primary-container">Universitas Muhammadiyah Surakarta · 2026/2027</p>
            </section>
            <main class="lg:col-span-7 flex items-center justify-center p-gutter-xl">
                <div class="w-full max-w-md flex flex-col gap-gutter-lg">
                    <div class="lg:hidden flex items-center gap-gutter-sm">
                        <div class="w-9 h-9 rounded bg-light-primary flex items-center justify-center"><span class="material-symbols-outlined text-[20px] text-light-on-primary" aria-hidden="true">account_tree</span></div>
                        <div class="flex flex-col"><span class="font-headline text-title-lg text-light-primary">ORMAWAOS</span><span class="font-mono text-mono-sm text-light-on-surface-variant">Administrasi &amp; Arsip Ormawa</span></div>
                    </div>
                    <div class="grid grid-cols-2 p-gutter-xs rounded bg-light-surface-container border border-light-outline-variant" role="tablist" aria-label="Mode autentikasi">
                        <a href="{{ route('login') }}" role="tab" @class(['px-gutter-md py-gutter-sm rounded-sm font-label text-label-lg text-center transition-colors duration-state-change ease-state-change', 'bg-light-surface-container-lowest text-light-primary' => request()->routeIs('login'), 'text-light-on-surface-variant hover:text-light-on-surface' => !request()->routeIs('login')])><span>Masuk</span></a>
                        <a href="{{ route('register') }}" role="tab" @class(['px-gutter-md py-gutter-sm rounded-sm font-label text-label-lg text-center transition-colors duration-state-change ease-state-change', 'bg-light-surface-container-lowest text-light-primary' => request()->routeIs('register'), 'text-light-on-surface-variant hover:text-light-on-surface' => !request()->routeIs('register')])><span>Daftar Akun</span></a>
                    </div>
                    <article class="flex flex-col gap-gutter-lg p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                        {{ $slot }}
                    </article>
                </div>
            </main>
        </div>
    </body>
</html>
