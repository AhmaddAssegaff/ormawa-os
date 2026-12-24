<x-app-layout>
    @php
        $allGroups = $groups ?? collect();
        $selGroup = $selectedGroup ?? null;
        $selId = $selGroup->id ?? request('group');
        $gCounts = $groupCounts ?? [];
        $totalGroups = $totalGroups ?? $allGroups->count();
        $membersList = $members ?? $selectedMembers ?? $groupMembers ?? ($selGroup->members ?? collect());
        $rolesSel = $rolesForSelectedGroup ?? $groupRoles ?? collect();
        $allRoles = $allRolesInOrg ?? $rolesInOrg ?? $allRoles ?? collect();
        $pending = $pendingInvitations ?? collect();
        $permLabels = ['manage_structure' => 'Kelola Struktur', 'manage_members' => 'Kelola Anggota', 'upload_documents' => 'Unggah Dokumen', 'manage_documents' => 'Kelola Dokumen', 'manage_permissions' => 'Kelola Izin', 'handover' => 'Serah Terima'];
        $rootLabel = 'Organisasi Utama' . ($organization->abbreviation ? ' (' . $organization->abbreviation . ')' : '');
    @endphp
    <div class="flex flex-col gap-gutter-lg">
        @if($errors->any())
            <div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm"><ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <header class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface">Struktur Organisasi &amp; Anggota</h1>
                <p class="font-body text-body-md text-light-on-surface-variant">Hierarki divisi dan sub-divisi dinamis dengan pemisahan keanggotaan serta jabatan fungsional.</p>
            </div>
            @if($canManageStructure ?? false)
                <button type="button" @click="$dispatch('toggle-add-group')" class="btn-primary" onclick="document.getElementById('add-group-form').style.display = document.getElementById('add-group-form').style.display === 'flex' ? 'none' : 'flex'"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span><span>Tambah Divisi</span></button>
            @endif
        </header>

        @if($canManageStructure ?? false)
            <form id="add-group-form" method="POST" action="{{ route('workspace.groups.store', $organization) }}" class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex-col gap-gutter-md" style="display:none">
                @csrf
                <h2 class="font-headline text-title-lg text-light-on-surface">Tambah Divisi / Sub-Divisi</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama Divisi</span><input type="text" name="name" required class="input" placeholder="Contoh: Divisi Kominfo"></label>
                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Induk</span>
                        <select name="parent_id" class="input">
                            <option value="{{ $organization->id }}">{{ $rootLabel }}</option>
                            @foreach($allGroups as $g)@if($g->id !== $organization->id)<option value="{{ $g->id }}">{{ $g->name }}</option>@endif @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-gutter-xs md:col-span-2"><span class="font-label text-label-md text-light-on-surface">Deskripsi</span><input type="text" name="description" class="input"></label>
                </div>
                <div class="flex justify-end"><x-primary-button>Tambah Divisi</x-primary-button></div>
            </form>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
            <section class="lg:col-span-4 rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-md flex flex-col gap-gutter-sm">
                <div class="flex items-center justify-between pb-gutter-sm border-b border-light-outline-variant">
                    <span class="font-headline text-title-md text-light-on-surface">Pohon Struktur</span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">{{ $totalGroups }} Grup</span>
                </div>
                <div class="flex flex-col gap-gutter-xs" role="tree" aria-label="Struktur divisi">
                    @include('workspace.partials.group-tree', ['groups' => $allGroups, 'parentId' => $organization->id, 'organization' => $organization, 'selectedGroupId' => $selId, 'groupCounts' => $gCounts, 'depth' => 0])
                    @if($allGroups->where('parent_id', $organization->id)->isEmpty())
                        <p class="font-body text-body-sm text-light-on-surface-variant px-gutter-sm py-gutter-sm">Belum ada divisi.</p>
                    @endif
                </div>
                @if($canManageMembers ?? false)
                    <form method="POST" action="{{ route('workspace.invite-code.rotate', $organization) }}" class="pt-gutter-md border-t border-light-outline-variant" onsubmit="return confirm('Rotasi kode undangan? Kode lama tidak lagi berlaku.')">
                        @csrf
                        <button type="submit" class="font-label text-label-md text-light-primary hover:underline inline-flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">restart_alt</span><span>Rotasi Kode Undangan</span></button>
                        @if($organization->invite_code)<p class="font-mono text-mono-sm text-light-on-surface-variant mt-gutter-xs">{{ $organization->invite_code }}</p>@endif
                    </form>
                @endif
            </section>

            <section class="lg:col-span-8 flex flex-col gap-gutter-md">
                <article class="p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col gap-gutter-md">
                    <div class="flex flex-wrap items-center justify-between gap-gutter-md">
                        <div class="flex flex-col gap-gutter-xs min-w-0">
                            <h2 class="font-headline text-headline-md text-light-on-surface">{{ $selGroup->name ?? 'Pilih Divisi' }}</h2>
                            <p class="font-body text-body-sm text-light-on-surface-variant">{{ $selGroup->description ?? '' }} Anggota di sub-divisi otomatis tercatat sebagai bagian dari {{ $selGroup->name ?? 'divisi ini' }} dan {{ $organization->abbreviation ?? $organization->name }}.</p>
                        </div>
                        @if(($canManageMembers ?? false) && $selGroup)
                            <form method="POST" action="{{ route('workspace.members.store', $organization) }}" class="flex flex-wrap items-center gap-gutter-sm">
                                @csrf
                                <input type="hidden" name="group_id" value="{{ $selGroup->id }}">
                                <input type="email" name="email" required placeholder="Undang via email kampus..." class="input !w-auto">
                                <select name="functional_role_id" class="input !w-auto">
                                    <option value="">Tanpa jabatan fungsional</option>
                                    @foreach($rolesSel as $role)<option value="{{ $role->id }}">{{ $role->role_name }}</option>@endforeach
                                </select>
                                <x-primary-button>Undang Anggota</x-primary-button>
                            </form>
                        @endif
                    </div>

                    @if(($canManageStructure ?? false) && $selGroup)
                        <details class="p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant">
                            <summary class="font-label text-label-lg text-light-primary cursor-pointer">Ubah / Hapus Divisi Ini</summary>
                            <form method="POST" action="{{ route('workspace.groups.update', [$organization, $selGroup]) }}" class="flex flex-col gap-gutter-md pt-gutter-md">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama</span><input type="text" name="name" value="{{ $selGroup->name }}" required class="input"></label>
                                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Induk</span>
                                        <select name="parent_id" class="input">
                                            <option value="{{ $organization->id }}" @selected($selGroup->parent_id == $organization->id)>{{ $rootLabel }}</option>
                                            @foreach($allGroups as $g)@if($g->id !== $selGroup->id && $g->id !== $organization->id)<option value="{{ $g->id }}" @selected($selGroup->parent_id == $g->id)>{{ $g->name }}</option>@endif @endforeach
                                        </select>
                                    </label>
                                    <label class="flex flex-col gap-gutter-xs md:col-span-2"><span class="font-label text-label-md text-light-on-surface">Deskripsi</span><input type="text" name="description" value="{{ $selGroup->description }}" class="input"></label>
                                </div>
                                <div class="flex justify-end"><x-secondary-button type="submit">Simpan Perubahan</x-secondary-button></div>
                            </form>
                            <form method="POST" action="{{ route('workspace.groups.destroy', [$organization, $selGroup]) }}" class="pt-gutter-md" onsubmit="return confirm('Hapus divisi ini?')">
                                @csrf @method('DELETE')
                                <x-danger-button>Hapus Divisi</x-danger-button>
                            </form>
                        </details>
                    @endif

                    <div x-data="{ tab: 'members' }">
                        <div class="flex items-center gap-gutter-md border-b border-light-outline-variant" role="tablist">
                            <button type="button" role="tab" @click="tab = 'members'" :class="tab === 'members' ? 'pb-gutter-sm border-b-2 border-light-primary font-label text-label-lg text-light-primary' : 'pb-gutter-sm border-b-2 border-transparent font-label text-label-lg text-light-on-surface-variant hover:text-light-on-surface'"><span>Daftar Anggota ({{ $membersList->count() }})</span></button>
                            <button type="button" role="tab" @click="tab = 'roles'" :class="tab === 'roles' ? 'pb-gutter-sm border-b-2 border-light-primary font-label text-label-lg text-light-primary' : 'pb-gutter-sm border-b-2 border-transparent font-label text-label-lg text-light-on-surface-variant hover:text-light-on-surface'"><span>Jabatan Fungsional &amp; Jobdesc</span></button>
                        </div>

                        <div role="tabpanel" x-show="tab === 'members'" class="overflow-x-auto pt-gutter-md">
                            <table class="w-full text-left border-collapse">
                                <thead class="table-head"><tr><th scope="col" class="table-th">Nama &amp; Email</th><th scope="col" class="table-th">Sub-Divisi</th><th scope="col" class="table-th">Jabatan Fungsional</th>@if($canManageMembers ?? false)<th scope="col" class="table-th text-right">Aksi</th>@endif</tr></thead>
                                <tbody class="divide-y divide-light-outline-variant">
                                    @forelse($membersList as $membership)
                                        <tr class="table-row">
                                            <td class="px-gutter-md py-gutter-md"><div class="flex flex-col"><span class="font-label text-label-lg text-light-on-surface">{{ $membership->user->name ?? '-' }}</span><span class="font-mono text-mono-sm text-light-on-surface-variant">{{ $membership->user->email ?? '-' }}</span></div></td>
                                            <td class="px-gutter-md py-gutter-md font-body text-body-sm text-light-on-surface-variant">{{ $membership->group->name ?? '-' }}</td>
                                            <td class="px-gutter-md py-gutter-md">
                                                <div class="flex flex-wrap gap-gutter-xs">
                                                    @forelse(($membership->functionalRoles ?? collect()) as $fr)<span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container text-light-primary font-label text-label-sm">{{ $fr->role_name }}</span>@empty<span class="font-body text-body-sm text-light-on-surface-variant">—</span>@endforelse
                                                </div>
                                                @if($canManageMembers ?? false)
                                                    @php $rolesInGroup = $allRoles->where('group_id', $membership->group_id); $assignedIds = ($membership->functionalRoles ?? collect())->pluck('id')->all(); @endphp
                                                    @if($rolesInGroup->isNotEmpty())
                                                        <form method="POST" action="{{ route('workspace.members.update', [$organization, $membership]) }}" class="flex flex-col gap-gutter-xs pt-gutter-sm">
                                                            @csrf @method('PUT')
                                                            @foreach($rolesInGroup as $r)
                                                                <label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="functional_role_ids[]" value="{{ $r->id }}" @checked(in_array($r->id, $assignedIds)) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $r->role_name }}</label>
                                                            @endforeach
                                                            <button type="submit" class="self-start font-label text-label-md text-light-primary hover:underline">Simpan Jabatan</button>
                                                        </form>
                                                    @endif
                                                @endif
                                            </td>
                                            @if($canManageMembers ?? false)
                                                <td class="px-gutter-md py-gutter-md text-right whitespace-nowrap">
                                                    <form method="POST" action="{{ route('workspace.members.destroy', [$organization, $membership]) }}" onsubmit="return confirm('Hapus anggota ini dari divisi?')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="font-label text-label-md text-light-error hover:underline">Hapus</button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-gutter-md py-gutter-md font-body text-body-md text-light-on-surface-variant">Belum ada anggota di grup ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            @if(($canManageMembers ?? false) && $pending->isNotEmpty())
                                <div class="pt-gutter-md flex flex-col gap-gutter-xs">
                                    <h3 class="font-headline text-title-md text-light-on-surface">Undangan Tertunda</h3>
                                    @foreach($pending as $inv)
                                        <div class="flex items-center justify-between gap-gutter-md p-gutter-sm rounded bg-light-surface-container-low border border-light-outline-variant">
                                            <div class="flex flex-col min-w-0"><span class="font-mono text-mono-sm text-light-on-surface truncate">{{ $inv->email }}</span><span class="font-body text-body-sm text-light-on-surface-variant">{{ $inv->group->name ?? '' }}@if($inv->expires_at) · berakhir {{ $inv->expires_at->translatedFormat('d M Y') }}@endif</span></div>
                                            <form method="POST" action="{{ route('workspace.invitations.destroy', [$organization, $inv]) }}" onsubmit="return confirm('Cabut undangan ini?')">@csrf @method('DELETE')<button type="submit" class="font-label text-label-md text-light-error hover:underline">Cabut</button></form>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div role="tabpanel" x-show="tab === 'roles'" x-cloak class="flex flex-col gap-gutter-md pt-gutter-md">
                            @forelse($rolesSel as $role)
                                <div class="p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant flex flex-col gap-gutter-sm">
                                    <div class="flex flex-wrap items-center justify-between gap-gutter-md">
                                        <span class="flex items-center gap-gutter-sm flex-wrap"><span class="font-headline text-title-md text-light-on-surface">{{ $role->role_name }}</span>@if($role->is_group_admin)<span class="badge-primary">Admin Grup</span>@endif</span>
                                        <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">{{ ($role->holders_count ?? $role->members_count ?? $role->memberships_count ?? 0) }} pemegang</span>
                                    </div>
                                    @if($role->jobdesc)<p class="font-body text-body-md text-light-on-surface-variant text-pretty">{{ $role->jobdesc }}</p>@endif
                                    @if(!empty($role->permissions))
                                        <div class="flex flex-wrap gap-gutter-xs">@foreach((array)$role->permissions as $pk)<span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-sm bg-light-surface-container text-light-primary font-label text-label-sm">{{ $permLabels[$pk] ?? $pk }}</span>@endforeach</div>
                                    @endif
                                    @if($canManageStructure ?? false)
                                        <details>
                                            <summary class="font-label text-label-md text-light-primary cursor-pointer">Ubah Jabatan</summary>
                                            <form method="POST" action="{{ route('workspace.roles.update', [$organization, $role]) }}" class="flex flex-col gap-gutter-md pt-gutter-md">
                                                @csrf @method('PUT')
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                                                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama Jabatan</span><input type="text" name="role_name" value="{{ $role->role_name }}" required class="input"></label>
                                                    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Jobdesc</span><input type="text" name="jobdesc" value="{{ $role->jobdesc }}" class="input"></label>
                                                </div>
                                                <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><input type="checkbox" name="is_group_admin" value="1" @checked($role->is_group_admin) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">Admin Grup</label>
                                                <div class="flex flex-wrap gap-gutter-md">
                                                    @foreach($permLabels as $key => $lbl)<label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, (array)($role->permissions ?? []))) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $lbl }}</label>@endforeach
                                                </div>
                                                <div class="flex justify-end"><x-secondary-button type="submit">Simpan Jabatan</x-secondary-button></div>
                                            </form>
                                            <form method="POST" action="{{ route('workspace.roles.destroy', [$organization, $role]) }}" class="pt-gutter-sm" onsubmit="return confirm('Hapus jabatan ini?')">@csrf @method('DELETE')<x-danger-button>Hapus Jabatan</x-danger-button></form>
                                        </details>
                                    @endif
                                </div>
                            @empty
                                <p class="font-body text-body-md text-light-on-surface-variant">Belum ada jabatan fungsional di grup ini.</p>
                            @endforelse

                            @if(($canManageStructure ?? false) && $selGroup)
                                <form method="POST" action="{{ route('workspace.roles.store', $organization) }}" class="p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant flex flex-col gap-gutter-md">
                                    @csrf
                                    <input type="hidden" name="group_id" value="{{ $selGroup->id }}">
                                    <h3 class="font-headline text-title-md text-light-on-surface">Tambah Jabatan Fungsional</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                                        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama Jabatan</span><input type="text" name="role_name" required class="input" placeholder="Contoh: Kepala Divisi"></label>
                                        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Jobdesc</span><input type="text" name="jobdesc" class="input"></label>
                                    </div>
                                    <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><input type="checkbox" name="is_group_admin" value="1" class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">Admin Grup</label>
                                    <div class="flex flex-wrap gap-gutter-md">
                                        @foreach($permLabels as $key => $lbl)<label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="permissions[]" value="{{ $key }}" class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $lbl }}</label>@endforeach
                                    </div>
                                    <div class="flex justify-end"><x-primary-button>Tambah Jabatan</x-primary-button></div>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </div>
</x-app-layout>
