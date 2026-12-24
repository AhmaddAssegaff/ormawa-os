<x-app-layout>
    @php
        $isAdmin = $isWorkspaceAdmin ?? false;
        $orgNameFull = $organization->name ?? ($organization->abbreviation ?? '');
        $orgShort = $organization->abbreviation ?? $organization->name ?? '';
        $periodName = $activePeriod->name ?? '';
        $docs = $latestDocuments ?? collect();
        $aCount = $accessibleCount ?? $docs->count();
        $memberCount = $activeMemberCount ?? 0;
        $restrCount = $restrictedCount ?? 0;
        $lockedCount = $lockedPeriodsCount ?? 0;
        $docsThis = $docsThisPeriodCount ?? 0;
        $divGroups = $divisionGroups ?? $topLevelGroups ?? collect();
        $gCounts = $groupCounts ?? [];
        $divCount = $divisionCount ?? null;
        $subCount = $subdivisionCount ?? $subDivisionCount ?? null;
        $asgPath = is_array($assignment ?? null) ? ($assignment['group_path'] ?? '') : (($assignment->group_path ?? null) ?: ($assignment->groupPath ?? ''));
        $asgRole = is_array($assignment ?? null) ? ($assignment['role_name'] ?? null) : (($assignment->role_name ?? null) ?: ($assignment->roleName ?? null));
        $coord = $coordinator ?? null;
        $coordName = is_array($coord) ? ($coord['name'] ?? null) : ($coord->name ?? null);
        $coordRole = is_array($coord) ? ($coord['role'] ?? null) : ($coord->role ?? null);
        $peerCount = $divisionPeersCount ?? 0;
    @endphp
    <div class="flex flex-col gap-gutter-lg">
        @if($isAdmin)
            <header class="flex flex-wrap items-center justify-between gap-gutter-md">
                <div class="flex flex-col gap-gutter-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface">Dashboard Periode Aktif</h1>
                    <p class="font-body text-body-md text-light-on-surface-variant">Ringkasan tata kelola {{ $orgNameFull }} · Periode <span class="font-mono tabular-nums">{{ $periodName }}</span></p>
                </div>
                <div class="flex flex-wrap items-center gap-gutter-sm">
                    @isset($previousPeriodName)
                        <a href="{{ route('workspace.arsip', $organization) }}" class="btn-secondary"><span>Buka Arsip {{ $previousPeriodName }}</span></a>
                    @endisset
                    <a href="{{ route('workspace.arsip.create', $organization) }}" class="btn-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span><span>Unggah Dokumen</span></a>
                </div>
            </header>
            <section aria-label="Statistik workspace" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg items-stretch">
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Anggota Aktif</span><span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">groups</span></div>
                    <div class="flex items-baseline gap-gutter-sm flex-wrap"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $memberCount }}</span><span class="font-body text-body-sm text-light-on-surface-variant">@if($divCount !== null || $subCount !== null)di {{ $divCount }} divisi &amp; {{ $subCount }} sub-divisi@endif</span></div>
                </article>
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Arsip Periode Ini</span><span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">description</span></div>
                    <div class="flex items-baseline gap-gutter-sm flex-wrap"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $docsThis }}</span><span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">{{ $restrCount }} dokumen terbatas RBAC</span></div>
                </article>
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Arsip Terkunci (Read-Only)</span><span class="material-symbols-outlined text-light-secondary text-[20px]" aria-hidden="true">inventory_2</span></div>
                    <div class="flex items-baseline gap-gutter-sm flex-wrap"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $lockedCount }}</span><span class="font-body text-body-sm text-light-on-surface-variant">periode tersimpan</span></div>
                </article>
            </section>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg">
                <section class="lg:col-span-7 flex flex-col gap-gutter-md">
                    <div class="flex items-center justify-between"><h2 class="font-headline text-title-lg text-light-on-surface">Dokumen Terbaru</h2><a href="{{ route('workspace.arsip', $organization) }}" class="font-label text-label-md text-light-primary hover:underline">Lihat semua</a></div>
                    <div class="w-full overflow-x-auto rounded-md border border-light-outline-variant bg-light-surface-container-lowest">
                        <table class="w-full text-left border-collapse">
                            <thead class="table-head"><tr><th scope="col" class="table-th">Nama Dokumen</th><th scope="col" class="table-th">Kategori</th><th scope="col" class="table-th">Hak Akses</th></tr></thead>
                            <tbody class="divide-y divide-light-outline-variant">
                                @forelse($docs as $doc)
                                    <tr class="table-row">
                                        <td class="px-gutter-md py-gutter-md"><div class="flex flex-col"><span class="font-label text-label-lg text-light-on-surface">{{ $doc->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant">Diunggah oleh {{ $doc->uploadedBy->name ?? '-' }}@if($doc->created_at) · {{ $doc->created_at->translatedFormat('d M Y') }}@endif</span></div></td>
                                        <td class="px-gutter-md py-gutter-md font-mono text-mono-sm text-light-on-surface-variant">{{ $doc->category }}</td>
                                        <td class="px-gutter-md py-gutter-md whitespace-nowrap"><x-access-badge :attachment="$doc" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-gutter-md py-gutter-md font-body text-body-md text-light-on-surface-variant">Belum ada dokumen.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="lg:col-span-5 flex flex-col gap-gutter-md">
                    <div class="flex items-center justify-between"><h2 class="font-headline text-title-lg text-light-on-surface">Struktur Divisi Aktif</h2><a href="{{ route('workspace.struktur', $organization) }}" class="font-label text-label-md text-light-primary hover:underline">Kelola pohon</a></div>
                    <div class="flex flex-col gap-gutter-sm">
                        @forelse($divGroups as $group)
                            <a href="{{ route('workspace.struktur', ['organization' => $organization, 'group' => $group->id]) }}" class="card-interactive">
                                <div class="flex flex-col gap-gutter-xs min-w-0"><span class="font-headline text-title-md text-light-on-surface truncate">{{ $group->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant">{{ $group->description ?? (($gCounts[$group->id] ?? ($group->subtree_member_count ?? 0)) . ' anggota') }}</span></div>
                                <span class="material-symbols-outlined text-light-on-surface-variant text-[18px] shrink-0" aria-hidden="true">chevron_right</span>
                            </a>
                        @empty
                            <p class="font-body text-body-sm text-light-on-surface-variant">Belum ada divisi.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @else
            <header class="flex flex-wrap items-center justify-between gap-gutter-md">
                <div class="flex flex-col gap-gutter-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface">Dashboard Anggota</h1>
                    <p class="font-body text-body-md text-light-on-surface-variant">Ringkasan keanggotaan Anda di {{ $orgShort }} · Periode <span class="font-mono tabular-nums">{{ $periodName }}</span></p>
                </div>
                <div class="flex items-center gap-gutter-sm">
                    <a href="{{ route('workspace.arsip', $organization) }}" class="btn-secondary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_open</span><span>Buka Arsip Dokumen</span></a>
                </div>
            </header>
            <section aria-label="Penugasan dan hak akses Anda" class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col md:flex-row md:items-center justify-between gap-gutter-lg">
                <div class="flex flex-col gap-gutter-xs max-w-2xl">
                    <div class="flex flex-wrap items-center gap-gutter-sm">
                        <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container text-light-primary font-label text-label-sm">Akses Anggota (Non-Admin)</span>
                        @if($asgPath)<span class="font-mono text-mono-sm text-light-on-surface-variant">{{ $asgPath }}</span>@endif
                    </div>
                    <h2 class="font-headline text-headline-md text-light-on-surface">{{ $asgRole ?? ($currentRoleLabel ?? 'Anggota') }}</h2>
                    <p class="font-body text-body-md text-light-on-surface-variant text-pretty">Anda memiliki akses baca dan unduh untuk dokumen Umum serta arsip Khusus Grup sesuai keanggotaan Anda. Pengelolaan struktur dan serah terima jabatan hanya tersedia untuk pengurus inti.</p>
                </div>
                @if($coordName)
                    <div class="flex flex-col gap-gutter-xs shrink-0 p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant min-w-[240px]">
                        <span class="font-label text-label-md text-light-on-surface-variant">Koordinator Langsung</span>
                        <span class="font-label text-label-lg text-light-on-surface">{{ $coordName }}</span>
                        @if($coordRole)<span class="font-body text-body-sm text-light-on-surface-variant">{{ $coordRole }}</span>@endif
                    </div>
                @endif
            </section>
            <section aria-label="Ringkasan akses anggota" class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg items-stretch">
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Dokumen Dapat Diakses</span><span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">description</span></div>
                    <div class="flex items-baseline gap-gutter-sm"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $aCount }}</span></div>
                </article>
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Rekan Satu Divisi</span><span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">groups</span></div>
                    <div class="flex items-baseline gap-gutter-sm"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $peerCount }}</span></div>
                </article>
                <article class="h-full flex flex-col justify-between gap-gutter-sm p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                    <div class="flex items-center justify-between"><span class="font-label text-label-md text-light-on-surface-variant">Arsip Periode Lampau</span><span class="material-symbols-outlined text-light-secondary text-[20px]" aria-hidden="true">inventory_2</span></div>
                    <div class="flex items-baseline gap-gutter-sm"><span class="font-headline text-display-lg text-light-on-surface tabular-nums">{{ $lockedCount }}</span><span class="font-body text-body-sm text-light-on-surface-variant">periode (Read-Only)</span></div>
                </article>
            </section>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg">
                <section class="lg:col-span-7 flex flex-col gap-gutter-md">
                    <div class="flex items-center justify-between"><h2 class="font-headline text-title-lg text-light-on-surface">Dokumen Tersedia untuk Anda</h2><a href="{{ route('workspace.arsip', $organization) }}" class="font-label text-label-md text-light-primary hover:underline">Lihat semua</a></div>
                    <div class="w-full overflow-x-auto rounded-md border border-light-outline-variant bg-light-surface-container-lowest">
                        <table class="w-full text-left border-collapse">
                            <thead class="table-head"><tr><th scope="col" class="table-th">Nama Dokumen</th><th scope="col" class="table-th">Kategori</th><th scope="col" class="table-th">Hak Akses</th></tr></thead>
                            <tbody class="divide-y divide-light-outline-variant">
                                @forelse($docs as $doc)
                                    <tr class="table-row">
                                        <td class="px-gutter-md py-gutter-md"><div class="flex flex-col"><span class="font-label text-label-lg text-light-on-surface">{{ $doc->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant">Diunggah oleh {{ $doc->uploadedBy->name ?? '-' }}@if($doc->created_at) · {{ $doc->created_at->translatedFormat('d M Y') }}@endif</span></div></td>
                                        <td class="px-gutter-md py-gutter-md font-mono text-mono-sm text-light-on-surface-variant">{{ $doc->category }}</td>
                                        <td class="px-gutter-md py-gutter-md whitespace-nowrap"><x-access-badge :attachment="$doc" /></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-gutter-md py-gutter-md font-body text-body-md text-light-on-surface-variant">Belum ada dokumen yang dapat Anda akses.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="lg:col-span-5 flex flex-col gap-gutter-md">
                    <div class="flex items-center justify-between"><h2 class="font-headline text-title-lg text-light-on-surface">Divisi &amp; Rekan Anda</h2><a href="{{ route('workspace.struktur', $organization) }}" class="font-label text-label-md text-light-primary hover:underline">Lihat direktori</a></div>
                    <div class="flex flex-col gap-gutter-sm">
                        @if($ownGroup ?? null)
                            <a href="{{ route('workspace.struktur', ['organization' => $organization, 'group' => $ownGroup->id]) }}" class="flex items-center justify-between gap-gutter-md p-gutter-md rounded-md bg-light-surface-container-lowest border border-light-primary transition-colors duration-state-change ease-state-change hover:bg-light-surface-container-low">
                                <div class="flex flex-col gap-gutter-xs min-w-0"><span class="font-headline text-title-md text-light-primary truncate">{{ $ownGroup->name }} (Grup Anda)</span><span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">{{ $gCounts[$ownGroup->id] ?? ($ownGroup->subtree_member_count ?? 0) }} anggota</span></div>
                                <span class="material-symbols-outlined text-light-primary text-[18px] shrink-0" aria-hidden="true">chevron_right</span>
                            </a>
                        @endif
                        @foreach(($siblingGroups ?? collect()) as $sib)
                            <a href="{{ route('workspace.struktur', ['organization' => $organization, 'group' => $sib->id]) }}" class="card-interactive">
                                <div class="flex flex-col gap-gutter-xs min-w-0"><span class="font-headline text-title-md text-light-on-surface truncate">{{ $sib->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">{{ $gCounts[$sib->id] ?? ($sib->subtree_member_count ?? 0) }} anggota</span></div>
                                <span class="material-symbols-outlined text-light-on-surface-variant text-[18px] shrink-0" aria-hidden="true">chevron_right</span>
                            </a>
                        @endforeach
                        @foreach($divGroups as $group)
                            @if(!isset($ownGroup) || $group->id !== $ownGroup->id)
                                <a href="{{ route('workspace.struktur', ['organization' => $organization, 'group' => $group->id]) }}" class="card-interactive">
                                    <div class="flex flex-col gap-gutter-xs min-w-0"><span class="font-headline text-title-md text-light-on-surface truncate">{{ $group->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">{{ $gCounts[$group->id] ?? ($group->subtree_member_count ?? 0) }} anggota</span></div>
                                    <span class="material-symbols-outlined text-light-on-surface-variant text-[18px] shrink-0" aria-hidden="true">chevron_right</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-app-layout>
