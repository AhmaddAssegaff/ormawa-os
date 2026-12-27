<?php

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\AttachmentPermission;
use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo data for "BEM FKI UMS" (manual seeder, NOT called by DatabaseSeeder).
 *
 * Run with: php artisan db:seed --class=WorkspaceDemoSeeder
 * Idempotent-ish: firstOrCreate/updateOrCreate keyed on natural keys.
 */
class WorkspaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguarded(function (): void {
            DB::transaction(function (): void {
                $this->seed();
            });
        });
    }

    private function seed(): void
    {
        // --- Users -------------------------------------------------------
        $makeUser = function (string $name, string $nim): User {
            return User::updateOrCreate(
                ['email' => "{$nim}@student.ums.ac.id"],
                ['name' => $name, 'password' => Hash::make('password')]
            );
        };

        $ketum = $makeUser('Nur Ihsan Al Ghifari', 'l200250001');
        $siti = $makeUser('Siti Rahmawati', 'l200250002');
        $ahmad = $makeUser('Ahmad Asseggaff', 'l200250034');
        $rania = $makeUser('Rania Putri Kusuma', 'l200250089');
        $bagus = $makeUser('Bagus Pratomo', 'l200260012');
        $fajar = $makeUser('Fajar Ramadhan', 'l200240015');
        $sekum = $makeUser('Dewi Anggraini', 'l200250045');
        $bendahara = $makeUser('Rizky Pratama Nugraha', 'l200250078');
        $nadia = $makeUser('Nadia Safitri', 'l200250101');
        $galang = $makeUser('Galang Ramadhan', 'l200250112');
        $putri = $makeUser('Putri Ayu Lestari', 'l200250123');

        // --- Groups ------------------------------------------------------
        $root = $this->group(null, 'BEM FKI UMS', 'BF', 'Badan Eksekutif Mahasiswa Fakultas Komunikasi dan Informatika Universitas Muhammadiyah Surakarta.', 'BEMFKI26');

        $bph = $this->group($root, 'Pengurus Harian', 'BPH', 'Ketua, Sekretaris Umum, dan Bendahara Umum.', null);
        $kominfo = $this->group($root, 'Divisi Kominfo', 'KOMINFO', 'Mengelola komunikasi, informasi, media kreatif, dan sistem informasi organisasi.', null);
        $riset = $this->group($root, 'Divisi Riset & Teknologi', 'RISTEK', 'Riset internal dan pengembangan teknologi organisasi.', null);
        $eksternal = $this->group($root, 'Divisi Hubungan Eksternal', 'HE', 'Menjalin relasi dengan pihak eksternal dan organisasi lain.', null);

        $media = $this->group($kominfo, 'Sub-Divisi Media Kreatif', 'MEDIA', 'Desain, publikasi, dan konten media organisasi.', null);
        $sisfo = $this->group($kominfo, 'Sub-Divisi Sistem Informasi', 'SISFO', 'Pengembangan dan pemeliharaan sistem informasi organisasi.', null);

        // --- Periods -----------------------------------------------------
        $p2324 = $this->period($root, '2023/2024', '2023-08-01', '2024-07-31', false);
        $p2425 = $this->period($root, '2024/2025', '2024-08-01', '2025-07-31', false);
        $p2526 = $this->period($root, '2025/2026', '2025-08-01', '2026-07-31', false);
        $p2627 = $this->period($root, '2026/2027', '2026-08-01', null, true);
        unset($p2324, $p2425);

        $allPerms = FunctionalRole::PERMISSIONS;

        // --- Functional roles (active period) ----------------------------
        $ketumRole = $this->role($root, $p2627, 'Ketua Umum', true, $allPerms, 'Memimpin BEM FKI UMS dan bertanggung jawab atas seluruh program kerja.');
        $sekumRole = $this->role($bph, $p2627, 'Sekretaris Umum', false, ['manage_structure', 'manage_members', 'upload_documents', 'manage_documents'], 'Mengelola administrasi, struktur, dan keanggotaan.');
        $bendaharaRole = $this->role($bph, $p2627, 'Bendahara Umum', false, ['upload_documents', 'manage_documents'], 'Mengelola keuangan dan dokumen anggaran organisasi.');
        // Same-named templates at root for BPH-level visibility in role lists.
        $this->role($root, $p2627, 'Sekretaris Umum', false, ['manage_structure', 'manage_members', 'upload_documents', 'manage_documents'], 'Mengelola administrasi, struktur, dan keanggotaan.');
        $this->role($root, $p2627, 'Bendahara Umum', false, ['upload_documents', 'manage_documents'], 'Mengelola keuangan dan dokumen anggaran organisasi.');

        $kepalaKominfo = $this->role($kominfo, $p2627, 'Kepala Divisi Kominfo', true, ['manage_members', 'upload_documents', 'manage_documents'], 'Memimpin Divisi Kominfo.');
        // Canonical short name used by seed consumers / tests that look it up.
        $kepalaKominfoAlias = $this->role($kominfo, $p2627, 'Kepala Divisi', true, ['manage_members', 'upload_documents', 'manage_documents'], 'Memimpin divisi.');

        $koordinatorMedia = $this->role($media, $p2627, 'Koordinator Media', false, ['upload_documents'], 'Mengkoordinasikan tim Media Kreatif.');
        $stafMedia = $this->role($media, $p2627, 'Staf Media Kreatif', false, [], 'Anggota tim Media Kreatif.');
        $stafPengembang = $this->role($sisfo, $p2627, 'Staf Pengembang', false, [], 'Mengembangkan sistem informasi organisasi.');
        $koordinatorSisfo = $this->role($sisfo, $p2627, 'Koordinator Sistem Informasi', false, ['upload_documents'], 'Mengkoordinasikan tim Sistem Informasi.');

        $kepalaRiset = $this->role($riset, $p2627, 'Kepala Divisi Riset & Teknologi', true, ['manage_members', 'upload_documents', 'manage_documents'], 'Memimpin Divisi Riset & Teknologi.');
        $stafRiset = $this->role($riset, $p2627, 'Staf Riset & Teknologi', false, [], 'Anggota Divisi Riset & Teknologi.');
        $kepalaEksternal = $this->role($eksternal, $p2627, 'Kepala Divisi Hubungan Eksternal', true, ['manage_members', 'upload_documents', 'manage_documents'], 'Memimpin Divisi Hubungan Eksternal.');
        $stafEksternal = $this->role($eksternal, $p2627, 'Staf Hubungan Eksternal', false, [], 'Anggota Divisi Hubungan Eksternal.');

        // --- Functional roles (previous period templates / history) -----
        $oldKetumRole = $this->role($root, $p2526, 'Ketua Umum', true, $allPerms, 'Memimpin BEM FKI UMS (2025/2026).');
        $this->role($bph, $p2526, 'Sekretaris Umum', false, ['manage_structure', 'manage_members', 'upload_documents', 'manage_documents'], 'Sekretaris Umum (2025/2026).');
        $this->role($bph, $p2526, 'Bendahara Umum', false, ['upload_documents', 'manage_documents'], 'Bendahara Umum (2025/2026).');
        $this->role($kominfo, $p2526, 'Kepala Divisi Kominfo', true, ['manage_members', 'upload_documents', 'manage_documents'], 'Kepala Divisi Kominfo (2025/2026).');
        $this->role($media, $p2526, 'Koordinator Media', false, ['upload_documents'], 'Koordinator Media (2025/2026).');
        $this->role($sisfo, $p2526, 'Staf Pengembang', false, [], 'Staf Pengembang (2025/2026).');

        // --- Memberships (active period) ---------------------------------
        $this->membership($ketum, $root, $p2627, [$ketumRole]);
        $this->membership($sekum, $bph, $p2627, [$sekumRole]);
        $this->membership($bendahara, $bph, $p2627, [$bendaharaRole]);
        $this->membership($ahmad, $kominfo, $p2627, [$kepalaKominfo, $kepalaKominfoAlias]);
        $this->membership($rania, $media, $p2627, [$koordinatorMedia]);
        $this->membership($siti, $media, $p2627, [$stafMedia]);
        $this->membership($bagus, $sisfo, $p2627, [$stafPengembang]);
        $this->membership($nadia, $riset, $p2627, [$kepalaRiset]);
        $this->membership($putri, $riset, $p2627, [$stafRiset]);
        $this->membership($galang, $eksternal, $p2627, [$kepalaEksternal]);
        // koordinatorSisfo / stafEksternal exist as templates without members.

        // --- Memberships (previous period) -------------------------------
        $this->membership($fajar, $root, $p2526, [$oldKetumRole]);
        $this->membership($sekum, $bph, $p2526, []);
        $this->membership($ahmad, $kominfo, $p2526, []);

        // --- Attachments (active period) ---------------------------------
        $adart = $this->attachment($root, $p2627, 'AD/ART BEM FKI UMS 2026/2027', 'AD/ART', 'org_wide', $sekum, '2026-08-15');
        $rab = $this->attachment($bph, $p2627, 'RAB Rapat Kerja Tahunan 2026', 'RAB', 'restricted', $bendahara, '2026-09-05');
        $notulensi = $this->attachment($kominfo, $p2627, 'Notulensi Rapat Koordinasi Kominfo', 'Notulensi', 'group_only', $ahmad, '2026-09-20');
        $panduan = $this->attachment($media, $p2627, 'Panduan Identitas Visual BEM FKI UMS', 'Pedoman', 'group_only', $rania, '2026-10-02');
        $proposal = $this->attachment($kominfo, $p2627, 'Proposal Workshop Desain & Publikasi', 'Proposal', 'group_only', $ahmad, '2026-10-18');
        $this->attachment($bph, $p2627, "LPJ Masa Ta'aruf Mahasiswa Baru 2026", 'LPJ', 'org_wide', $bendahara, '2026-11-10');

        // Restricted RAB: visible to Bendahara Umum (and Ketua Umum) roles.
        $this->permission($rab, role: $bendaharaRole);
        $this->permission($rab, role: $ketumRole);
        unset($adart, $notulensi, $panduan, $proposal);

        // --- Attachments (previous period) -------------------------------
        $this->attachment($root, $p2526, 'LPJ Akhir Tahun 2025/2026', 'LPJ', 'org_wide', $fajar, '2026-06-20');
        $this->attachment($bph, $p2526, 'AD/ART BEM FKI UMS 2025/2026', 'AD/ART', 'org_wide', $sekum, '2025-09-01');
    }

    private function group(?Group $parent, string $name, string $abbreviation, ?string $description, ?string $inviteCode): Group
    {
        $query = Group::query()->where('name', $name);

        if ($parent === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parent->getKey());
        }

        $group = $query->first();

        $attributes = [
            'abbreviation' => $abbreviation,
            'description' => $description,
            'logo_url' => null,
        ];

        if ($inviteCode !== null) {
            $attributes['invite_code'] = $this->uniqueInviteCode($group, $inviteCode);
        }

        if ($group === null) {
            return Group::create(array_merge($attributes, [
                'parent_id' => $parent?->getKey(),
                'name' => $name,
            ]));
        }

        $group->forceFill($attributes)->save();

        return $group->fresh();
    }

    private function uniqueInviteCode(?Group $existing, string $code): string
    {
        $candidate = $code;
        $suffix = 1;

        while (Group::query()->where('invite_code', $candidate)
            ->when($existing !== null, fn ($q) => $q->whereKeyNot($existing->getKey()))
            ->exists()) {
            $candidate = $code.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function period(Group $root, string $name, string $start, ?string $end, bool $active): Period
    {
        $period = Period::firstOrNew([
            'group_id' => $root->getKey(),
            'name' => $name,
        ]);

        $period->forceFill([
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => $active,
        ])->save();

        return $period->fresh();
    }

    /**
     * @param  string[]  $permissions
     */
    private function role(Group $group, Period $period, string $name, bool $isGroupAdmin, array $permissions, ?string $jobdesc): FunctionalRole
    {
        $role = FunctionalRole::firstOrNew([
            'group_id' => $group->getKey(),
            'period_id' => $period->getKey(),
            'role_name' => $name,
        ]);

        // functional_roles has no created_at column, so the model's default
        // timestamp handling must be disabled here (updated_at is set manually).
        $role->timestamps = false;

        $role->forceFill([
            'jobdesc' => $jobdesc,
            'is_group_admin' => $isGroupAdmin,
            'permissions' => $permissions,
            'updated_at' => now(),
        ])->save();

        return $role->fresh();
    }

    /**
     * @param  FunctionalRole[]  $roles
     */
    private function membership(User $user, Group $group, Period $period, array $roles = []): Membership
    {
        $membership = Membership::firstOrNew([
            'user_id' => $user->getKey(),
            'group_id' => $group->getKey(),
            'period_id' => $period->getKey(),
        ]);

        $membership->forceFill(['joined_at' => now()])->save();
        $membership = $membership->fresh();

        foreach ($roles as $role) {
            // MembershipRole (Pivot) has no explicit $table in the model, so
            // insert directly to avoid it guessing "membership_role".
            DB::table('membership_roles')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'membership_id' => $membership->getKey(),
                'functional_role_id' => $role->getKey(),
                'assigned_at' => now(),
            ]);
        }

        return $membership;
    }

    private function attachment(Group $group, Period $period, string $name, string $category, string $visibility, User $uploadedBy, string $createdAt): Attachment
    {
        $slug = Str::slug($name);
        $path = "attachments/demo/{$slug}.pdf";

        Storage::disk('local')->put($path, "%PDF-1.4 demo document: {$name}\n");

        $attachment = Attachment::firstOrNew([
            'period_id' => $period->getKey(),
            'name' => $name,
        ]);

        $attachment->forceFill([
            'group_id' => $group->getKey(),
            'file_url' => $path,
            'category' => $category,
            'visibility' => $visibility,
            'uploaded_by_id' => $uploadedBy->getKey(),
            'mime_type' => 'application/pdf',
            'file_size' => Storage::disk('local')->size($path),
        ])->save();

        $attachment->forceFill(['created_at' => $createdAt.' 09:00:00'])->save();

        return $attachment->fresh();
    }

    private function permission(Attachment $attachment, ?Group $group = null, ?FunctionalRole $role = null, ?User $user = null, string $accessLevel = 'view'): AttachmentPermission
    {
        return AttachmentPermission::firstOrCreate([
            'attachment_id' => $attachment->getKey(),
            'target_group_id' => $group?->getKey(),
            'target_role_id' => $role?->getKey(),
            'target_user_id' => $user?->getKey(),
        ], ['access_level' => $accessLevel]);
    }
}
