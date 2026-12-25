<?php

namespace Tests\Feature\Workspace;

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class MemberInviteTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_admin_inviting_registered_email_creates_membership_immediately(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $role = $this->addRole($divisi, $period, 'Staf Kominfo');
        $target = User::factory()->create(['email' => 'registered@student.ums.ac.id']);

        $this->actingAs($admin)->post("/workspace/{$root->id}/members", [
            'email' => $target->email,
            'group_id' => $divisi->id,
            'functional_role_id' => $role->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'user_id' => $target->id,
            'group_id' => $divisi->id,
            'period_id' => $period->id,
        ]);
        $membership = Membership::query()->where('user_id', $target->id)->first();
        $this->assertTrue($membership->functionalRoles->contains($role));
    }

    public function test_admin_inviting_unknown_email_creates_pending_invitation_then_registration_accepts_it(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $role = $this->addRole($divisi, $period, 'Staf Kominfo');

        $this->actingAs($admin)->post("/workspace/{$root->id}/members", [
            'email' => 'newperson@student.ums.ac.id',
            'group_id' => $divisi->id,
            'functional_role_id' => $role->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'email' => 'newperson@student.ums.ac.id',
            'group_id' => $divisi->id,
            'period_id' => $period->id,
            'functional_role_id' => $role->id,
            'accepted_at' => null,
        ]);
        $this->assertDatabaseMissing('memberships', ['group_id' => $divisi->id, 'period_id' => $period->id]);

        auth()->logout();

        $response = $this->post('/register', [
            'name' => 'New Person',
            'email' => 'newperson@student.ums.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $newUser = User::query()->where('email', 'newperson@student.ums.ac.id')->first();
        $this->assertNotNull($newUser);
        $this->assertDatabaseHas('memberships', [
            'user_id' => $newUser->id,
            'group_id' => $divisi->id,
            'period_id' => $period->id,
        ]);
        $invitation = Invitation::query()->where('email', 'newperson@student.ums.ac.id')->first();
        $this->assertNotNull($invitation->accepted_at);
        $response->assertRedirect("/workspace/{$root->id}/dashboard");
    }

    public function test_admin_can_assign_and_remove_roles_via_update(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        $roleA = $this->addRole($divisi, $period, 'Staf A');
        $roleB = $this->addRole($divisi, $period, 'Staf B');
        [$memberUser, $membership] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($admin)->put("/workspace/{$root->id}/members/{$membership->id}", [
            'functional_role_ids' => [$roleA->id, $roleB->id],
        ])->assertRedirect();

        $this->assertTrue($membership->fresh()->functionalRoles->contains($roleA));
        $this->assertTrue($membership->fresh()->functionalRoles->contains($roleB));

        $this->actingAs($admin)->put("/workspace/{$root->id}/members/{$membership->id}", [
            'functional_role_ids' => [],
        ])->assertRedirect();

        $this->assertSame(0, $membership->fresh()->functionalRoles()->count());
    }

    public function test_admin_can_remove_member_and_revoke_invitation(): void
    {
        ['root' => $root, 'period' => $period, 'adminUser' => $admin] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$memberUser, $membership] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($admin)->delete("/workspace/{$root->id}/members/{$membership->id}")->assertRedirect();
        $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);

        $invitation = Invitation::factory()->create([
            'group_id' => $divisi->id,
            'period_id' => $period->id,
            'invited_by' => $admin->id,
            'accepted_at' => null,
        ]);

        $this->actingAs($admin)->delete("/workspace/{$root->id}/invitations/{$invitation->id}")->assertRedirect();
        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }

    public function test_plain_member_cannot_invite(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();
        $divisi = $this->addGroup($root, 'Divisi Kominfo');
        [$member] = $this->addPlainMember($root, $period, $divisi);

        $this->actingAs($member)->post("/workspace/{$root->id}/members", [
            'email' => 'someone@student.ums.ac.id',
            'group_id' => $divisi->id,
        ])->assertForbidden();
    }
}
