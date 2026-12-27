<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class WorkspaceAccessTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_non_member_gets_403_on_all_workspace_pages(): void
    {
        ['root' => $root] = $this->createOrgWithAdmin();
        $outsider = User::factory()->create();

        foreach (['dashboard', 'struktur', 'arsip', 'serah-terima'] as $page) {
            $this->actingAs($outsider)
                ->get("/workspace/{$root->id}/{$page}")
                ->assertForbidden();
        }
    }

    public function test_member_of_other_organization_gets_403(): void
    {
        ['root' => $rootA] = $this->createOrgWithAdmin();

        $orgB = $this->createOrgWithAdmin([
            'name' => 'BEM FP UMS',
            'abbreviation' => 'BFP',
            'invite_code' => 'BEMFP26',
        ], [
            'name' => 'Admin Org B',
            'email' => 'admin-b@student.ums.ac.id',
        ]);
        // adminUser of B is a member of B only; admin of A must not access B.
        $memberOfB = $orgB['adminUser'];

        $this->actingAs($memberOfB)
            ->get("/workspace/{$rootA->id}/dashboard")
            ->assertForbidden();
    }

    public function test_member_can_open_own_dashboard(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();

        $this->actingAs($admin)
            ->get("/workspace/{$root->id}/dashboard")
            ->assertOk()
            ->assertSee($root->name)
            ->assertSee($root->abbreviation);
    }

    public function test_plain_member_can_open_dashboard_struktur_and_arsip(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)->get("/workspace/{$root->id}/dashboard")->assertOk();
        $this->actingAs($member)->get("/workspace/{$root->id}/struktur")->assertOk();
        $this->actingAs($member)->get("/workspace/{$root->id}/arsip")->assertOk();
    }
}
