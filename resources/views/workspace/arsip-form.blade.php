@php
    $isEdit = isset($attachment) && $attachment;
    $groupsList = $groupsInOrg ?? $groups ?? collect();
    $rolesList = $rolesInOrg ?? collect();
    $membersList = $membersInOrg ?? collect();
    $grantedGroupIds = old('grant_group_ids', $isEdit && isset($attachment->permissions) ? $attachment->permissions->whereNotNull('group_id')->pluck('group_id')->all() : []);
    $grantedRoleIds = old('grant_role_ids', $isEdit && isset($attachment->permissions) ? $attachment->permissions->whereNotNull('role_id')->pluck('role_id')->all() : ($isEdit && isset($attachment->permissions) ? $attachment->permissions->whereNotNull('functional_role_id')->pluck('functional_role_id')->all() : []));
    $grantedUserIds = old('grant_user_ids', $isEdit && isset($attachment->permissions) ? $attachment->permissions->whereNotNull('user_id')->pluck('user_id')->all() : []);
    $curAccess = old('access_level', $isEdit && isset($attachment->permissions) && $attachment->permissions->contains('access_level', 'edit') ? 'edit' : 'view');
@endphp
<div class="flex flex-col gap-gutter-md">
    <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama Dokumen</span><input type="text" name="name" value="{{ old('name', $attachment->name ?? '') }}" required class="input" placeholder="Contoh: RAB Rapat Kerja Tahunan 2026"><x-input-error :messages="$errors->get('name')" /></label>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Kategori</span>
            <select name="category" required class="input">
                @foreach(['AD/ART','LPJ','RAB','Notulensi','Proposal','Pedoman','Lainnya'] as $cat)<option value="{{ $cat }}" @selected(old('category', $attachment->category ?? '') === $cat)>{{ $cat }}</option>@endforeach
            </select><x-input-error :messages="$errors->get('category')" />
        </label>
        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Visibilitas</span>
            <select name="visibility" required class="input">
                <option value="org_wide" @selected(old('visibility', $attachment->visibility ?? 'org_wide') === 'org_wide')>Umum — Seluruh Anggota</option>
                <option value="group_only" @selected(old('visibility', $attachment->visibility ?? '') === 'group_only')>Khusus Grup</option>
                <option value="restricted" @selected(old('visibility', $attachment->visibility ?? '') === 'restricted')>Terbatas — Hanya yang diberi izin</option>
            </select><x-input-error :messages="$errors->get('visibility')" />
        </label>
        <label class="flex flex-col gap-gutter-xs md:col-span-2"><span class="font-label text-label-md text-light-on-surface">Unit / Divisi Pemilik</span>
            <select name="group_id" class="input">
                @foreach($groupsList as $g)
                    <option value="{{ $g->id }}" @selected((string) old('group_id', $attachment->group_id ?? ($organization->id ?? '')) === (string) $g->id)>{{ $g->parent_id === null ? 'Organisasi Utama' : $g->name }}@if($g->parent_id === null && $organization->abbreviation) ({{ $organization->abbreviation }})@endif</option>
                @endforeach
            </select><x-input-error :messages="$errors->get('group_id')" />
        </label>
        <label class="flex flex-col gap-gutter-xs md:col-span-2"><span class="font-label text-label-md text-light-on-surface">Berkas (PDF/dokumen){{ $isEdit ? ' — biarkan kosong jika tidak diganti' : '' }}</span><input type="file" name="file" @if(!$isEdit) required @endif class="input" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,image/*"><x-input-error :messages="$errors->get('file')" /></label>
    </div>

    <fieldset class="flex flex-col gap-gutter-sm p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant">
        <legend class="font-label text-label-md text-light-on-surface px-gutter-xs">Tingkat Akses Pemberian Izin</legend>
        <div class="flex flex-wrap gap-gutter-lg">
            <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><input type="radio" name="access_level" value="view" @checked($curAccess === 'view') class="border-light-outline-variant text-light-primary focus:ring-light-primary">Lihat / Unduh</label>
            <label class="inline-flex items-center gap-gutter-sm font-body text-body-md text-light-on-surface"><input type="radio" name="access_level" value="edit" @checked($curAccess === 'edit') class="border-light-outline-variant text-light-primary focus:ring-light-primary">Ubah (Edit)</label>
        </div>
    </fieldset>

    <fieldset class="flex flex-col gap-gutter-sm p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant">
        <legend class="font-label text-label-md text-light-on-surface px-gutter-xs">Beri Izin ke Grup</legend>
        <div class="flex flex-wrap gap-gutter-md">
            @forelse($groupsList as $g)<label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="grant_group_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, (array)$grantedGroupIds)) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $g->parent_id === null ? 'Organisasi Utama' : $g->name }}</label>@empty<span class="font-body text-body-sm text-light-on-surface-variant">Belum ada grup.</span>@endforelse
        </div>
    </fieldset>

    <fieldset class="flex flex-col gap-gutter-sm p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant">
        <legend class="font-label text-label-md text-light-on-surface px-gutter-xs">Beri Izin ke Jabatan Fungsional</legend>
        <div class="flex flex-wrap gap-gutter-md">
            @forelse($rolesList as $r)<label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="grant_role_ids[]" value="{{ $r->id }}" @checked(in_array($r->id, (array)$grantedRoleIds)) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $r->role_name }}</label>@empty<span class="font-body text-body-sm text-light-on-surface-variant">Belum ada jabatan fungsional.</span>@endforelse
        </div>
    </fieldset>

    <fieldset class="flex flex-col gap-gutter-sm p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant">
        <legend class="font-label text-label-md text-light-on-surface px-gutter-xs">Beri Izin ke Anggota</legend>
        <div class="flex flex-wrap gap-gutter-md">
            @forelse($membersList as $m)
                @php $u = $m->user ?? $m; @endphp
                <label class="inline-flex items-center gap-gutter-sm font-body text-body-sm text-light-on-surface"><input type="checkbox" name="grant_user_ids[]" value="{{ $u->id }}" @checked(in_array($u->id, (array)$grantedUserIds)) class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary">{{ $u->name }} <span class="font-mono text-mono-sm text-light-on-surface-variant">{{ $u->email }}</span></label>
            @empty<span class="font-body text-body-sm text-light-on-surface-variant">Belum ada anggota.</span>@endforelse
        </div>
    </fieldset>
</div>
