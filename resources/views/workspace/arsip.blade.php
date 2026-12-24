<x-app-layout>
    @php
        $isAdmin = $isWorkspaceAdmin ?? false;
        $cats = $categories ?? ($isAdmin ? ['Semua','AD/ART','LPJ','RAB','Notulensi','Proposal'] : ['Semua','AD/ART','Notulensi','Pedoman','Proposal']);
        $selPeriod = $selectedPeriod ?? null;
        $selCat = $selectedCategory ?? null;
        $orgRootId = $organization->id ?? null;
    @endphp
    <div class="flex flex-col gap-gutter-lg">
        @if($errors->any())
            <div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm"><ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <header class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface">@if($isAdmin)Arsip Dokumen &amp; Hak Akses@else Arsip Dokumen @endif</h1>
                <p class="font-body text-body-md text-light-on-surface-variant">@if($isAdmin)Penyimpanan terpusat AD/ART, notulensi, proposal, LPJ, dan RAB dengan kontrol visibilitas per jabatan.@else Dokumen yang dapat Anda baca dan unduh berdasarkan keanggotaan dan akses Umum.@endif</p>
            </div>
            @if($isAdmin)
                @if(($canUploadDocuments ?? false) && $selPeriod && $selPeriod->is_active)
                    <a href="{{ route('workspace.arsip.create', $organization) }}" class="btn-primary"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span><span>Unggah Dokumen</span></a>
                @endif
            @else
                <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container text-light-on-surface-variant font-label text-label-sm"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">download</span><span>Akses Baca &amp; Unduh</span></span>
            @endif
        </header>

        <section class="p-gutter-md rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-wrap items-center gap-gutter-xs" role="group" aria-label="Filter kategori dokumen">
                @foreach($cats as $cat)
                    @php $isActiveCat = ($selCat ?? 'Semua') === $cat || (!$selCat && $cat === 'Semua'); $catParams = array_filter(['period' => $selPeriod->id ?? request('period'), 'category' => $cat === 'Semua' ? null : $cat]); @endphp
                    <a href="{{ route('workspace.arsip', array_merge(['organization' => $organization], $catParams)) }}" @class(['px-gutter-sm py-gutter-xs rounded-sm font-label text-label-md transition-colors duration-state-change ease-state-change', 'bg-light-primary text-light-on-primary' => $isActiveCat, 'bg-light-surface-container-low text-light-on-surface-variant hover:bg-light-surface-container' => !$isActiveCat])>{{ $cat }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('workspace.arsip', $organization) }}" class="flex items-center gap-gutter-sm">
                @if($selCat && $selCat !== 'Semua')<input type="hidden" name="category" value="{{ $selCat }}">@endif
                <select name="period" aria-label="Pilih periode arsip" onchange="this.form.submit()" class="select-input">
                    @foreach(($periods ?? collect()) as $period)
                        <option value="{{ $period->id }}" @selected($selPeriod && $selPeriod->id == $period->id)>Periode {{ $period->name }}@if($period->is_active) (Aktif)@endif</option>
                    @endforeach
                </select>
            </form>
        </section>

        <div class="w-full overflow-x-auto rounded-md border border-light-outline-variant bg-light-surface-container-lowest">
            <table class="w-full text-left border-collapse">
                <thead class="table-head"><tr><th scope="col" class="table-th">Nama Berkas</th><th scope="col" class="table-th">Kategori</th><th scope="col" class="table-th">Unit / Divisi</th><th scope="col" class="table-th">Hak Akses @if($isAdmin)(RBAC)@endif</th><th scope="col" class="table-th text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-light-outline-variant">
                    @forelse(($attachments ?? collect()) as $doc)
                        @php
                            $ext = strtoupper($doc->mime_type ? (str_contains($doc->mime_type, 'pdf') ? 'PDF' : (str_contains($doc->mime_type, '/') ? strtoupper(explode('/', $doc->mime_type)[1]) : 'BERKAS')) : (isset($doc->file_path) && $doc->file_path ? strtoupper(pathinfo($doc->file_path, PATHINFO_EXTENSION) ?: 'BERKAS') : 'BERKAS'));
                            $size = $doc->file_size ?? null;
                            $sizeStr = !$size ? '' : ($size >= 1048576 ? number_format($size/1048576, 1) . ' MB' : max(1, round($size/1024)) . ' KB');
                            $unit = ($doc->group && $orgRootId && $doc->group->id == $orgRootId) ? 'Organisasi Utama' : ($doc->group->name ?? 'Organisasi Utama');
                            $badgeLabel = match($doc->visibility) {
                                'org_wide' => 'Umum (Seluruh Anggota)',
                                'group_only' => 'Khusus Grup (' . ($doc->group->abbreviation ?? $doc->group->name ?? 'Grup') . ')',
                                'restricted' => null,
                                default => 'Umum',
                            };
                        @endphp
                        <tr class="table-row">
                            <td class="px-gutter-md py-gutter-md"><div class="flex flex-col"><span class="font-label text-label-lg text-light-on-surface">{{ $doc->name }}</span><span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">{{ $ext }}@if($sizeStr) · {{ $sizeStr }}@endif@if($doc->created_at) · {{ $doc->created_at->translatedFormat('d M Y') }}@endif</span></div></td>
                            <td class="px-gutter-md py-gutter-md font-mono text-mono-sm text-light-on-surface">{{ $doc->category }}</td>
                            <td class="px-gutter-md py-gutter-md font-body text-body-sm text-light-on-surface-variant">{{ $unit }}</td>
                            <td class="px-gutter-md py-gutter-md whitespace-nowrap">
                                @if($doc->visibility === 'restricted')
                                    <x-access-badge :attachment="$doc" label="Terbatas" />
                                    @if(isset($doc->permissions) && $doc->permissions->isNotEmpty())<span class="font-mono text-mono-sm text-light-on-surface-variant ms-gutter-xs">({{ $doc->permissions->count() }} izin)</span>@endif
                                @else
                                    <x-access-badge :attachment="$doc" :label="$badgeLabel" />
                                @endif
                            </td>
                            <td class="px-gutter-md py-gutter-md text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-gutter-md">
                                    @if($doc->visibility === 'restricted' && ($canManagePermissions ?? false))
                                        <a href="{{ route('workspace.arsip.edit', [$organization, $doc]) }}" class="font-label text-label-md text-light-primary hover:underline">Atur Izin</a>
                                    @else
                                        <a href="{{ route('workspace.arsip.download', [$organization, $doc]) }}" class="font-label text-label-md text-light-primary hover:underline">Unduh</a>
                                    @endif
                                    @if(($canManageDocuments ?? false) && $selPeriod && $selPeriod->is_active)
                                        <a href="{{ route('workspace.arsip.edit', [$organization, $doc]) }}" class="font-label text-label-md text-light-on-surface-variant hover:text-light-on-surface hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('workspace.arsip.destroy', [$organization, $doc]) }}" onsubmit="return confirm('Hapus dokumen ini?')" class="inline">@csrf @method('DELETE')<button type="submit" class="font-label text-label-md text-light-error hover:underline">Hapus</button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-gutter-md py-gutter-md font-body text-body-md text-light-on-surface-variant">Belum ada dokumen yang dapat Anda akses pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
