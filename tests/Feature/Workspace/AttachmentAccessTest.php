<?php

namespace Tests\Feature\Workspace;

use App\Models\Attachment;
use App\Models\AttachmentPermission;
use App\Models\Group;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class AttachmentAccessTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('attachments/sample.pdf', '%PDF-1.4 sample');
    }

    private function uploadPayload(Group $group, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Dokumen Uji',
            'category' => 'Notulensi',
            'visibility' => 'org_wide',
            'group_id' => $group->id,
            'file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    public function test_admin_upload_persists_file_and_row(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();

        $this->actingAs($admin)
            ->post("/workspace/{$root->id}/arsip", $this->uploadPayload($root, ['name' => 'Notulensi Rapat Uji']))
            ->assertRedirect();

        $attachment = Attachment::query()->where('name', 'Notulensi Rapat Uji')->first();
        $this->assertNotNull($attachment);
        $this->assertSame('Notulensi', $attachment->category);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertNotNull($attachment->file_size);
        $this->assertSame($admin->id, $attachment->uploaded_by_id);
        $this->assertStringStartsWith('attachments/', $attachment->file_url);
        Storage::disk('local')->assertExists($attachment->file_url);
    }

    public function test_member_without_upload_permission_cannot_upload(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)
            ->post("/workspace/{$root->id}/arsip", $this->uploadPayload($divisi))
            ->assertForbidden();
    }

    public function test_org_wide_downloadable_by_other_group_member(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $kominfo = $this->addGroup($root, 'Divisi Kominfo');
        $riset = $this->addGroup($root, 'Divisi Riset & Teknologi');
        [$risetMember] = $this->addPlainMember($root, $period, $riset);

        $attachment = Attachment::factory()->create([
            'group_id' => $kominfo->id,
            'period_id' => $period->id,
            'visibility' => 'org_wide',
            'uploaded_by_id' => $admin->id,
        ]);

        $this->actingAs($risetMember)
            ->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")
            ->assertOk();
    }

    public function test_group_only_downloadable_by_owning_group_and_descendant_but_not_other_divisi(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $kominfo = $this->addGroup($root, 'Divisi Kominfo');
        $media = $this->addGroup($kominfo, 'Sub-Divisi Media Kreatif');
        $riset = $this->addGroup($root, 'Divisi Riset & Teknologi');

        [$kominfoMember] = $this->addPlainMember($root, $period, $kominfo);
        [$mediaMember] = $this->addPlainMember($root, $period, $media);
        [$risetMember] = $this->addPlainMember($root, $period, $riset);

        $attachment = Attachment::factory()->create([
            'group_id' => $kominfo->id,
            'period_id' => $period->id,
            'visibility' => 'group_only',
            'uploaded_by_id' => $admin->id,
        ]);

        $this->actingAs($kominfoMember)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertOk();
        $this->actingAs($mediaMember)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertOk();
        $this->actingAs($risetMember)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertForbidden();
    }

    public function test_restricted_only_granted_role_uploader_and_root_admin_can_download(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $bph = $this->addGroup($root, 'Pengurus Harian');
        $bendaharaRole = $this->addRole($bph, $period, 'Bendahara Umum', ['permissions' => ['upload_documents']]);

        $bendahara = User::factory()->create();
        $this->addMember($root, $period, $bendahara, $bph, [$bendaharaRole]);

        [$otherMember] = $this->addPlainMember($root, $period, $bph);

        $attachment = Attachment::factory()->create([
            'group_id' => $bph->id,
            'period_id' => $period->id,
            'visibility' => 'restricted',
            'uploaded_by_id' => $bendahara->id,
        ]);
        AttachmentPermission::factory()->forRole($bendaharaRole)->create([
            'attachment_id' => $attachment->id,
            'access_level' => 'view',
        ]);

        // Uploader + granted-role holder (same user here) and root admin.
        $this->actingAs($bendahara)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertOk();
        $this->actingAs($admin)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertOk();
        // Non-granted member.
        $this->actingAs($otherMember)->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")->assertForbidden();
    }

    public function test_at_ur_izin_grant_allows_new_user_to_download(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $bph = $this->addGroup($root, 'Pengurus Harian');
        [$member, $membership] = $this->addPlainMember($root, $period, $bph);

        $attachment = Attachment::factory()->create([
            'group_id' => $bph->id,
            'period_id' => $period->id,
            'visibility' => 'restricted',
            'uploaded_by_id' => $admin->id,
        ]);

        $this->actingAs($member)
            ->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")
            ->assertForbidden();

        $this->actingAs($admin)->put("/workspace/{$root->id}/arsip/{$attachment->id}", [
            'name' => $attachment->name,
            'category' => $attachment->category ?? 'Notulensi',
            'visibility' => 'restricted',
            'group_id' => $bph->id,
            'access_level' => 'view',
            'grant_user_ids' => [$member->id],
        ])->assertRedirect();

        $this->actingAs($member)
            ->get("/workspace/{$root->id}/arsip/{$attachment->id}/download")
            ->assertOk();
    }

    public function test_category_and_period_filters(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $oldPeriod = Period::factory()->forGroup($root)->inactive()->create(['name' => '2025/2026']);

        Attachment::factory()->create([
            'group_id' => $root->id, 'period_id' => $period->id, 'category' => 'LPJ',
            'visibility' => 'org_wide', 'uploaded_by_id' => $admin->id, 'name' => 'LPJ Aktif Unik',
        ]);
        Attachment::factory()->create([
            'group_id' => $root->id, 'period_id' => $period->id, 'category' => 'RAB',
            'visibility' => 'org_wide', 'uploaded_by_id' => $admin->id, 'name' => 'RAB Aktif Unik',
        ]);
        Attachment::factory()->create([
            'group_id' => $root->id, 'period_id' => $oldPeriod->id, 'category' => 'LPJ',
            'visibility' => 'org_wide', 'uploaded_by_id' => $admin->id, 'name' => 'LPJ Lama Unik',
        ]);

        $this->actingAs($admin)
            ->get("/workspace/{$root->id}/arsip?category=LPJ")
            ->assertOk()
            ->assertSee('LPJ Aktif Unik')
            ->assertDontSee('RAB Aktif Unik');

        $this->actingAs($admin)
            ->get("/workspace/{$root->id}/arsip?period={$oldPeriod->id}")
            ->assertOk()
            ->assertSee('LPJ Lama Unik')
            ->assertDontSee('LPJ Aktif Unik');
    }

    public function test_old_period_attachment_cannot_be_edited_or_deleted_even_by_admin(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $oldPeriod = Period::factory()->forGroup($root)->inactive()->create(['name' => '2025/2026']);

        $attachment = Attachment::factory()->create([
            'group_id' => $root->id,
            'period_id' => $oldPeriod->id,
            'visibility' => 'org_wide',
            'uploaded_by_id' => $admin->id,
        ]);

        $this->actingAs($admin)->put("/workspace/{$root->id}/arsip/{$attachment->id}", [
            'name' => 'Changed Name',
            'category' => $attachment->category ?? 'LPJ',
            'visibility' => 'org_wide',
            'group_id' => $root->id,
        ])->assertForbidden();

        $this->actingAs($admin)
            ->delete("/workspace/{$root->id}/arsip/{$attachment->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);
    }
}
