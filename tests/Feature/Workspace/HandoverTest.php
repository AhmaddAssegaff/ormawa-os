<?php

namespace Tests\Feature\Workspace;

use App\Models\FunctionalRole;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class HandoverTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_non_ketum_member_cannot_open_or_post_serah_terima(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)->get("/workspace/{$root->id}/serah-terima")->assertForbidden();
        $this->actingAs($member)->post("/workspace/{$root->id}/serah-terima", [
            'period_name' => '2027/2028',
            'successor_email' => 'someone@student.ums.ac.id',
        ])->assertForbidden();
    }

    public function test_ketum_posting_unknown_successor_email_fails_validation(): void
    {
        ['root' => $root, 'adminUser' => $admin] = $this->createOrgWithAdmin();

        $response = $this->actingAs($admin)->post("/workspace/{$root->id}/serah-terima", [
            'period_name' => '2027/2028',
            'successor_email' => 'unknown@student.ums.ac.id',
        ]);

        $this->assertTrue(
            $response->status() === 422 || (bool) session('errors'),
            'Expected 422 or session validation errors for unknown successor.'
        );
    }

    public function test_successful_handover_rotates_period_roles_and_membership(): void
    {
        ['root' => $root, 'period' => $oldPeriod, 'adminUser' => $admin, 'ketumRole' => $oldKetumRole] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $divisiRole = $this->addRole($divisi, $oldPeriod, 'Staf Kominfo', ['permissions' => ['upload_documents']]);
        [$oldMember, $oldMembership] = $this->addPlainMember($root, $oldPeriod, $divisi);

        $successor = User::factory()->create(['email' => 'successor@student.ums.ac.id']);

        $this->actingAs($admin)->post("/workspace/{$root->id}/serah-terima", [
            'period_name' => '2027/2028',
            'successor_email' => $successor->email,
        ])->assertRedirect();

        $oldPeriod->refresh();
        $this->assertFalse((bool) $oldPeriod->is_active);
        $this->assertNotNull($oldPeriod->end_time);

        $newPeriod = Period::query()->where('group_id', $root->id)->where('name', '2027/2028')->first();
        $this->assertNotNull($newPeriod);
        $this->assertTrue((bool) $newPeriod->is_active);

        // Role templates copied with same names bound to the new period.
        $this->assertDatabaseHas('functional_roles', [
            'group_id' => $root->id,
            'period_id' => $newPeriod->id,
            'role_name' => 'Ketua Umum',
        ]);
        $this->assertDatabaseHas('functional_roles', [
            'group_id' => $divisi->id,
            'period_id' => $newPeriod->id,
            'role_name' => 'Staf Kominfo',
        ]);

        // Successor is a root member of the new period holding the copied Ketum role.
        $successorMembership = Membership::query()
            ->where('user_id', $successor->id)
            ->where('group_id', $root->id)
            ->where('period_id', $newPeriod->id)
            ->first();
        $this->assertNotNull($successorMembership);

        $newKetumRole = FunctionalRole::query()
            ->where('period_id', $newPeriod->id)
            ->where('role_name', 'Ketua Umum')
            ->first();
        $this->assertNotNull($newKetumRole);
        $this->assertContains('handover', $newKetumRole->permissions);
        $this->assertTrue($successorMembership->functionalRoles->contains($newKetumRole));

        // Other old members are NOT carried into the new period.
        $this->assertDatabaseMissing('memberships', [
            'user_id' => $oldMember->id,
            'period_id' => $newPeriod->id,
        ]);
        $this->assertDatabaseMissing('memberships', [
            'user_id' => $admin->id,
            'period_id' => $newPeriod->id,
        ]);

        // History page (as new Ketum) shows the old period.
        $this->actingAs($successor)
            ->get("/workspace/{$root->id}/serah-terima")
            ->assertOk()
            ->assertSee($oldPeriod->name);
    }

    public function test_plain_member_get_serah_terima_is_forbidden(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        [$member] = $this->addPlainMember($root, $period, $root);

        $this->actingAs($member)->get("/workspace/{$root->id}/serah-terima")->assertForbidden();
    }
}
