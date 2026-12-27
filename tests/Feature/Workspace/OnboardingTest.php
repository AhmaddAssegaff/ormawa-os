<?php

namespace Tests\Feature\Workspace;

use App\Models\Group;
use App\Models\Membership;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Workspace\Concerns\BuildsWorkspace;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use BuildsWorkspace, RefreshDatabase;

    public function test_user_without_membership_is_redirected_from_dashboard_to_onboarding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/onboarding');
    }

    public function test_user_can_create_organization_via_onboarding(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/onboarding', [
            'name' => 'BEM FKI UMS',
            'abbreviation' => 'BF',
            'period_name' => '2026/2027',
            'job_title' => 'Ketua Umum',
        ]);

        $root = Group::query()->whereNull('parent_id')->where('name', 'BEM FKI UMS')->first();
        $this->assertNotNull($root);
        $this->assertNotNull($root->invite_code);
        $response->assertRedirect("/workspace/{$root->id}/dashboard");

        $period = Period::query()->where('group_id', $root->id)->first();
        $this->assertNotNull($period);
        $this->assertTrue((bool) $period->is_active);
        $this->assertSame('2026/2027', $period->name);

        $membership = Membership::query()
            ->where('user_id', $user->id)
            ->where('group_id', $root->id)
            ->where('period_id', $period->id)
            ->first();
        $this->assertNotNull($membership);

        $this->assertDatabaseHas('membership_roles', [
            'membership_id' => $membership->id,
        ]);
        $role = $membership->functionalRoles()->first();
        $this->assertNotNull($role);
        $this->assertTrue((bool) $role->is_group_admin);
    }

    public function test_user_can_join_organization_by_invite_code(): void
    {
        ['root' => $root, 'period' => $period] = $this->createOrgWithAdmin();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/onboarding/join', [
            'invite_code' => 'BEMFKI26',
        ]);

        $response->assertRedirect("/workspace/{$root->id}/dashboard");
        $this->assertDatabaseHas('memberships', [
            'user_id' => $user->id,
            'group_id' => $root->id,
            'period_id' => $period->id,
        ]);

        $membership = Membership::query()->where('user_id', $user->id)->first();
        $this->assertSame(0, $membership->functionalRoles()->count());
    }

    public function test_join_with_invalid_invite_code_fails(): void
    {
        $this->createOrgWithAdmin();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/onboarding/join', [
            'invite_code' => 'INVALID1',
        ]);

        $this->assertTrue(
            $response->status() === 422 || session('errors'),
            'Expected 422 or validation errors for invalid invite code.'
        );
        $this->assertDatabaseMissing('memberships', ['user_id' => $user->id]);
    }
}
