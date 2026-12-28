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
        @php
            $org = $organization ?? null;
            $orgInitials = $org ? ($org->abbreviation ?? collect(explode(' ', $org->name ?? ''))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('')) : '+';
            if ($orgInitials === '') { $orgInitials = '+'; }
            $userName = auth()->user()?->name ?? '';
            $userInitials = collect(explode(' ', $userName))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'P';
            $orgName = $org ? ($org->abbreviation ?? $org->name) : 'Belum ada Ormawa';
            $orgSubline = $currentRoleLabel ?? ($org ? 'ORMAWAOS' : 'Pilih atau buat baru');
            $orgSublineFull = $org ? (($currentRoleLabel ?? 'Anggota') . ' · ORMAWAOS') : 'Pilih atau buat baru';
            $navDashboard = $org ? route('workspace.dashboard', $org) : null;
            $navStruktur = $org ? route('workspace.struktur', $org) : null;
            $navArsip = $org ? route('workspace.arsip', $org) : null;
            $navSerah = ($org && ($isKetuaUmum ?? false)) ? route('workspace.serah-terima', $org) : null;
        @endphp
        <div class="min-h-screen flex">
            <aside class="hidden md:flex w-60 shrink-0 min-h-screen bg-light-surface-container-lowest border-r border-light-outline-variant flex-col justify-between p-gutter-md sticky top-0 h-screen overflow-y-auto">
                <div class="flex flex-col gap-gutter-lg">
                    <div class="relative flex flex-col gap-gutter-sm pb-gutter-md border-b border-light-outline-variant" x-data="{ open: false }">
                        <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="listbox" class="w-full flex items-center justify-between gap-gutter-sm p-gutter-xs -mx-gutter-xs rounded text-left transition-colors duration-state-change ease-state-change hover:bg-light-surface-container-low focus:outline-none focus:ring-2 focus:ring-light-primary">
                            <div class="flex items-center gap-gutter-sm min-w-0">
                                <div class="w-8 h-8 shrink-0 rounded {{ $org ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface-container-high text-light-on-surface-variant border border-light-outline-variant' }} flex items-center justify-center font-headline text-title-md">@if($org)<span class="text-[11px] leading-none">{{ \Illuminate\Support\Str::limit($orgInitials, 4, '') }}</span>@else<span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>@endif</div>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-headline text-title-md text-light-on-surface truncate">{{ $orgName }}</span>
                                    <span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $orgSublineFull }}</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant shrink-0" aria-hidden="true">unfold_more</span>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" role="listbox" aria-label="Pilih organisasi mahasiswa" class="flex flex-col gap-gutter-xs absolute inset-x-0 top-[52px] z-30 rounded-md bg-light-surface-container-lowest border border-light-outline-variant shadow-sm p-gutter-xs">
                            <div class="px-gutter-sm py-gutter-xs border-b border-light-outline-variant flex items-center justify-between gap-2">
                                <span class="font-label text-label-sm text-light-on-surface-variant truncate">Organisasi ({{ isset($organizations) && $organizations ? $organizations->count() : 0 }})</span>
                                <span class="font-mono text-mono-sm text-light-on-surface-variant shrink-0">ORMAWAOS</span>
                            </div>
                            <div class="flex flex-col gap-gutter-xs max-h-72 overflow-y-auto">
                                @forelse(($organizations ?? collect()) as $orgItem)
                                    <a href="{{ route('workspace.dashboard', $orgItem) }}" role="option" class="w-full flex items-center justify-between gap-gutter-sm px-gutter-sm py-gutter-sm rounded {{ $org && $org->id === $orgItem->id ? 'bg-light-surface-container' : 'hover:bg-light-surface-container-low' }} transition-colors duration-state-change ease-state-change">
                                        <div class="flex items-center gap-gutter-sm min-w-0">
                                            <div class="w-7 h-7 shrink-0 rounded bg-light-primary text-light-on-primary flex items-center justify-center font-label text-label-sm">{{ collect(explode(' ', $orgItem->abbreviation ?? $orgItem->name ?? ''))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: '+' }}</div>
                                            <div class="flex flex-col min-w-0">
                                                <span class="font-label text-label-lg text-light-on-surface truncate">{{ $orgItem->abbreviation ?? $orgItem->name }}</span>
                                                <span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $orgItem->name }}</span>
                                            </div>
                                        </div>
                                        @if($org && $org->id === $orgItem->id)<span class="material-symbols-outlined text-[18px] text-light-primary shrink-0" aria-hidden="true">check</span>@endif
                                    </a>
                                @empty
                                    <div class="px-gutter-sm py-gutter-md flex flex-col gap-gutter-xs text-center">
                                        <span class="font-label text-label-md text-light-on-surface">Belum ada keanggotaan</span>
                                        <span class="font-body text-body-sm text-light-on-surface-variant">Buat workspace baru atau gabung dengan kode undangan pengurus.</span>
                                    </div>
                                @endforelse
                            </div>
                            <div class="pt-gutter-xs mt-gutter-xs border-t border-light-outline-variant">
                                <a href="{{ route('onboarding') }}" class="w-full flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded text-light-primary font-label text-label-md transition-colors duration-state-change ease-state-change hover:bg-light-surface-container-low">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
                                    <span class="truncate">Gabung / Buat Ormawa</span>
                                </a>
                            </div>
                        </div>
                        @if($org && ($activePeriod ?? null))
                            <span role="status" class="inline-flex items-center gap-gutter-xs self-start px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label text-label-sm tabular-nums"><span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span><span>Periode Aktif {{ $activePeriod->name }}</span></span>
                        @elseif(!$org)
                            <div class="flex flex-col gap-gutter-xs">
                                <span role="status" class="inline-flex items-center gap-gutter-xs self-start px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container text-light-on-surface-variant font-label text-label-sm"><span class="w-1.5 h-1.5 rounded-full bg-light-on-surface-variant" aria-hidden="true"></span><span>Belum Terhubung Ormawa</span></span>
                                <a href="{{ route('onboarding') }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded text-light-primary font-label text-label-md hover:bg-light-surface-container-low"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">add_circle</span><span>Gabung / Buat Ormawa</span></a>
                            </div>
                        @endif
                    </div>
                    <nav aria-label="Navigasi utama" class="flex flex-col gap-gutter-xs">
                        @if($navDashboard)
                            <a href="{{ $navDashboard }}" @class(['flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded font-label text-label-lg transition-colors duration-state-change ease-state-change', 'bg-light-surface-container text-light-primary font-semibold' => request()->routeIs('workspace.dashboard'), 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface' => !request()->routeIs('workspace.dashboard')])><span class="material-symbols-outlined text-[18px]" aria-hidden="true">dashboard</span><span>Dashboard</span></a>
                        @else
                            <span aria-disabled="true" class="flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded text-light-on-surface-variant/50 font-label text-label-lg cursor-not-allowed"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">dashboard</span><span>Dashboard</span></span>
                        @endif
                        @if($navStruktur)
                            <a href="{{ $navStruktur }}" @class(['flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded font-label text-label-lg transition-colors duration-state-change ease-state-change', 'bg-light-surface-container text-light-primary font-semibold' => request()->routeIs('workspace.struktur'), 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface' => !request()->routeIs('workspace.struktur')])><span class="material-symbols-outlined text-[18px]" aria-hidden="true">groups</span><span>Struktur &amp; Anggota</span></a>
                        @else
                            <span aria-disabled="true" class="flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded text-light-on-surface-variant/50 font-label text-label-lg cursor-not-allowed"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">groups</span><span>Struktur &amp; Anggota</span></span>
                        @endif
                        @if($navArsip)
                            <a href="{{ $navArsip }}" @class(['flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded font-label text-label-lg transition-colors duration-state-change ease-state-change', 'bg-light-surface-container text-light-primary font-semibold' => request()->routeIs('workspace.arsip*'), 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface' => !request()->routeIs('workspace.arsip*')])><span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_open</span><span>Arsip Dokumen</span></a>
                        @else
                            <span aria-disabled="true" class="flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded text-light-on-surface-variant/50 font-label text-label-lg cursor-not-allowed"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_open</span><span>Arsip Dokumen</span></span>
                        @endif
                        @if($navSerah)
                            <a href="{{ $navSerah }}" @class(['flex items-center gap-gutter-sm px-gutter-sm py-gutter-sm rounded font-label text-label-lg transition-colors duration-state-change ease-state-change', 'bg-light-surface-container text-light-primary font-semibold' => request()->routeIs('workspace.serah-terima*'), 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface' => !request()->routeIs('workspace.serah-terima*')])><span class="material-symbols-outlined text-[18px]" aria-hidden="true">swap_horiz</span><span>Serah Terima Jabatan</span></a>
                        @endif
                    </nav>
                </div>
                <div class="flex flex-col gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
                    <div class="flex items-center gap-gutter-sm">
                        <div class="w-8 h-8 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center font-label text-label-sm">{{ $userInitials }}</div>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label text-label-md text-light-on-surface truncate">{{ $userName }}</span>
                            <span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $currentRoleLabel ?? 'Belum ada organisasi' }}</span>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="flex w-full items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded text-light-on-surface-variant font-label text-label-md transition-colors duration-state-change ease-state-change hover:bg-light-surface-container-low hover:text-light-on-surface">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person</span>
                        <span>Profil</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded text-light-on-surface-variant font-label text-label-md transition-colors duration-state-change ease-state-change hover:bg-light-surface-container-low hover:text-light-on-surface">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">logout</span>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>
            <div class="flex-1 min-w-0 flex flex-col">
                <div class="md:hidden bg-light-surface-container-lowest border-b border-light-outline-variant px-gutter-md py-gutter-sm flex flex-col gap-gutter-sm sticky top-0 z-20">
                    <div class="flex items-center justify-between gap-gutter-sm">
                        <div class="flex items-center gap-gutter-sm min-w-0">
                            <div class="w-8 h-8 shrink-0 rounded bg-light-primary text-light-on-primary flex items-center justify-center font-label text-label-sm">{{ $org ? \Illuminate\Support\Str::limit($orgInitials, 4, '') : '+' }}</div>
                            <div class="flex flex-col min-w-0"><span class="font-headline text-title-md truncate">{{ $orgName }}</span><span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $orgSublineFull }}</span></div>
                        </div>
                        <a href="{{ route('onboarding') }}" class="text-light-primary font-label text-label-md inline-flex items-center gap-gutter-xs shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>Ormawa</a>
                    </div>
                    <nav aria-label="Navigasi utama" class="flex items-center gap-gutter-xs overflow-x-auto">
                        @if($navDashboard)<a href="{{ $navDashboard }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded whitespace-nowrap font-label text-label-md {{ request()->routeIs('workspace.dashboard') ? 'bg-light-surface-container text-light-primary font-semibold' : 'text-light-on-surface-variant' }}"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">dashboard</span>Dashboard</a>@endif
                        @if($navStruktur)<a href="{{ $navStruktur }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded whitespace-nowrap font-label text-label-md {{ request()->routeIs('workspace.struktur') ? 'bg-light-surface-container text-light-primary font-semibold' : 'text-light-on-surface-variant' }}"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">groups</span>Struktur &amp; Anggota</a>@endif
                        @if($navArsip)<a href="{{ $navArsip }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded whitespace-nowrap font-label text-label-md {{ request()->routeIs('workspace.arsip*') ? 'bg-light-surface-container text-light-primary font-semibold' : 'text-light-on-surface-variant' }}"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">folder_open</span>Arsip Dokumen</a>@endif
                        @if($navSerah)<a href="{{ $navSerah }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded whitespace-nowrap font-label text-label-md {{ request()->routeIs('workspace.serah-terima*') ? 'bg-light-surface-container text-light-primary font-semibold' : 'text-light-on-surface-variant' }}"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">swap_horiz</span>Serah Terima</a>@endif
                        <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded whitespace-nowrap font-label text-label-md text-light-on-surface-variant"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">person</span>Profil</a>
                    </nav>
                </div>
                @isset($header)
                    <header class="bg-light-surface-container-lowest border-b border-light-outline-variant"><div class="max-w-6xl mx-auto px-gutter-xl py-gutter-lg">{{ $header }}</div></header>
                @endisset
                <main class="flex-1 p-gutter-md md:p-gutter-xl">
                    <div class="max-w-6xl mx-auto">
                        @if(session('status'))
                            <div class="mb-gutter-lg px-gutter-md py-gutter-sm rounded-sm bg-success-container text-on-success-container font-label text-label-md">{{ session('status') }}</div>
                        @endif
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
