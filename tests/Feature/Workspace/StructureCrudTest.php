<?php

namespace Tests\Feature\Workspace;

use App\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class StructureCrudTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_admin_can_create_group_and_sub_group(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();

        $this->actingAs($admin)->post("/workspace/{$root->id}/groups", [
            'name' => 'Divisi Kominfo',
            'parent_id' => $root->id,
            'description' => 'Divisi komunikasi dan informasi',
        ])->assertRedirect();

        $divisi = Group::query()->where('name', 'Divisi Kominfo')->first();
        $this->assertNotNull($divisi);
        $this->assertSame($root->id, $divisi->parent_id);

        $this->actingAs($admin)->post("/workspace/{$root->id}/groups", [
            'name' => 'Sub-Divisi Media Kreatif',
            'parent_id' => $divisi->id,
            'description' => 'Sub divisi media',
        ])->assertRedirect();

        $this->assertDatabaseHas('groups', [
            'name' => 'Sub-Divisi Media Kreatif',
            'parent_id' => $divisi->id,
        ]);
    }

    public function test_admin_can_rename_group(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');

        $this->actingAs($admin)->put("/workspace/{$root->id}/groups/{$divisi->id}", [
            'name' => 'Divisi KOMINFO',
            'parent_id' => $root->id,
            'description' => 'Updated',
        ])->assertRedirect();

        $this->assertDatabaseHas('groups', ['id' => $divisi->id, 'name' => 'Divisi KOMINFO']);
    }

    public function test_admin_can_delete_empty_group(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Sementara');

        $this->actingAs($admin)->delete("/workspace/{$root->id}/groups/{$divisi->id}")->assertRedirect();

        $this->assertDatabaseMissing('groups', ['id' => $divisi->id]);
    }

    public function test_delete_group_with_children_is_blocked(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $this->addGroup($divisi, 'Sub-Divisi Media Kreatif');

        $response = $this->actingAs($admin)->delete("/workspace/{$root->id}/groups/{$divisi->id}");

        $this->assertContains($response->status(), [302, 422]);
        if ($response->status() === 302) {
            $this->assertTrue((bool) session('errors'));
        }
        $this->assertDatabaseHas('groups', ['id' => $divisi->id]);
    }

    public function test_delete_group_with_active_members_is_blocked(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $this->addPlainMember($root, $period, $divisi);

        $response = $this->actingAs($admin)->delete("/workspace/{$root->id}/groups/{$divisi->id}");

        $this->assertContains($response->status(), [302, 422]);
        $this->assertDatabaseHas('groups', ['id' => $divisi->id]);
    }

    public function test_plain_member_cannot_mutate_structure_but_can_view_it(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)->get("/workspace/{$root->id}/struktur")->assertOk();
        $this->actingAs($member)->post("/workspace/{$root->id}/groups", [
            'name' => 'Divisi Baru', 'parent_id' => $root->id,
        ])->assertForbidden();
        $this->actingAs($member)->put("/workspace/{$root->id}/groups/{$divisi->id}", [
            'name' => 'Hacked', 'parent_id' => $root->id,
        ])->assertForbidden();
        $this->actingAs($member)->delete("/workspace/{$root->id}/groups/{$divisi->id}")->assertForbidden();

        $this->assertDatabaseMissing('groups', ['name' => 'Divisi Baru']);
        $this->assertDatabaseHas('groups', ['id' => $divisi->id, 'name' => 'Divisi Kominfo']);
    }
}
