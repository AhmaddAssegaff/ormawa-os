<?php

namespace Tests\Feature\Workspace;

use App\Models\FunctionalRole;
use App\Models\Membership;
use App\Models\MembershipRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class FunctionalRoleTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_admin_can_create_role_with_permissions(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');

        $this->actingAs($admin)->post("/workspace/{$root->id}/roles", [
            'group_id' => $divisi->id,
            'role_name' => 'Kepala Divisi Kominfo',
            'jobdesc' => 'Memimpin divisi',
            'is_group_admin' => '1',
            'permissions' => ['manage_members', 'upload_documents'],
        ])->assertRedirect();

        $role = FunctionalRole::query()->where('role_name', 'Kepala Divisi Kominfo')->first();
        $this->assertNotNull($role);
        $this->assertSame($period->id, $role->period_id);
        $this->assertTrue((bool) $role->is_group_admin);
        $this->assertContains('manage_members', $role->permissions);
        $this->assertContains('upload_documents', $role->permissions);
    }

    public function test_admin_can_update_role_jobdesc_and_permissions(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $role = $this->addRole($divisi, $period, 'Staf Kominfo', ['permissions' => []]);

        $this->actingAs($admin)->put("/workspace/{$root->id}/roles/{$role->id}", [
            'group_id' => $divisi->id,
            'role_name' => 'Staf Kominfo',
            'jobdesc' => 'Updated jobdesc',
            'permissions' => ['upload_documents'],
        ])->assertRedirect();

        $role->refresh();
        $this->assertSame('Updated jobdesc', $role->jobdesc);
        $this->assertContains('upload_documents', $role->permissions);
    }

    public function test_admin_can_delete_unassigned_role(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $role = $this->addRole($divisi, $period, 'Role Sementara');

        $this->actingAs($admin)->delete("/workspace/{$root->id}/roles/{$role->id}")->assertRedirect();

        $this->assertDatabaseMissing('functional_roles', ['id' => $role->id]);
    }

    public function test_delete_assigned_role_is_blocked(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $role = $this->addRole($divisi, $period, 'Staf Terpakai');
        $this->addPlainMember($root, $period, $divisi);
        // Assign the role to a fresh member so it is in use in the active period.
        [$user] = $this->addPlainMember($root, $period, $divisi);
        $membership = Membership::query()->where('user_id', $user->id)->first();
        MembershipRole::factory()->create([
            'membership_id' => $membership->id,
            'functional_role_id' => $role->id,
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($admin)->delete("/workspace/{$root->id}/roles/{$role->id}");

        $this->assertContains($response->status(), [302, 422]);
        $this->assertDatabaseHas('functional_roles', ['id' => $role->id]);
    }

    public function test_plain_member_cannot_create_role(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)->post("/workspace/{$root->id}/roles", [
            'group_id' => $divisi->id,
            'role_name' => 'Role Ilegal',
            'permissions' => [],
        ])->assertForbidden();

        $this->assertDatabaseMissing('functional_roles', ['role_name' => 'Role Ilegal']);
    }
}
