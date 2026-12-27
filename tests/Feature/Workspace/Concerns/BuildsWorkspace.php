<?php

namespace Tests\Feature\Workspace\Concerns;

use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\Membership;
use App\Models\MembershipRole;
use App\Models\Period;
use App\Models\User;

/**
 * Shared builders for workspace feature tests.
 *
 * Contract assumed (parallel backend):
 *  - root Group has parent_id null and an invite_code
 *  - active Period belongs to the root group
 *  - workspace admin = membership at root with a FunctionalRole whose
 *    is_group_admin is true (Ketua Umum carries all permissions incl. handover)
 */
trait BuildsWorkspace
{
    /**
     * @return array{root: Group, period: Period, adminUser: User, adminMembership: Membership, ketumRole: FunctionalRole}
     */
    protected function createOrgWithAdmin(array $orgAttributes = [], array $adminAttributes = []): array
    {
        $root = Group::factory()->create(array_merge([
            'parent_id' => null,
            'name' => 'BEM FKI UMS',
            'abbreviation' => 'BF',
            'invite_code' => 'BEMFKI26',
        ], $orgAttributes));

        $period = Period::factory()->forGroup($root)->create([
            'name' => '2026/2027',
            'is_active' => true,
            'start_time' => now()->startOfYear(),
            'end_time' => null,
        ]);

        $adminUser = User::factory()->create(array_merge([
            'name' => 'Nur Ihsan Al Ghifari',
            'email' => 'l200250001@student.ums.ac.id',
        ], $adminAttributes));

        $ketumRole = $this->addRole($root, $period, 'Ketua Umum', [
            'is_group_admin' => true,
            'jobdesc' => 'Memimpin organisasi',
            'permissions' => FunctionalRole::PERMISSIONS,
        ]);

        $adminMembership = $this->addMember($root, $period, $adminUser, $root, [$ketumRole]);

        return [
            'root' => $root,
            'period' => $period,
            'adminUser' => $adminUser,
            'adminMembership' => $adminMembership,
            'ketumRole' => $ketumRole,
        ];
    }

    /**
     * @param  FunctionalRole[]  $roles
     */
    protected function addMember(Group $root, Period $period, User $user, Group $group, array $roles = []): Membership
    {
        $membership = Membership::factory()->create([
            'user_id' => $user->getKey(),
            'group_id' => $group->getKey(),
            'period_id' => $period->getKey(),
            'joined_at' => now(),
        ]);

        foreach ($roles as $role) {
            // Insert the pivot directly: Membership::functionalRoles() currently
            // calls withTimestamps(false), which makes attach() try to write a
            // non-existent pivot updated_at column.
            MembershipRole::factory()->create([
                'membership_id' => $membership->getKey(),
                'functional_role_id' => $role->getKey(),
                'assigned_at' => now(),
            ]);
        }

        return $membership->fresh();
    }

    protected function addGroup(Group $parent, string $name, array $attributes = []): Group
    {
        return Group::factory()->create(array_merge([
            'parent_id' => $parent->getKey(),
            'name' => $name,
            'invite_code' => null,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function addRole(Group $group, ?Period $period, string $name, array $attributes = []): FunctionalRole
    {
        return FunctionalRole::factory()->create(array_merge([
            'group_id' => $group->getKey(),
            'period_id' => $period?->getKey(),
            'role_name' => $name,
            'permissions' => [],
            'is_group_admin' => false,
        ], $attributes));
    }

    /**
     * Create a plain (no workspace permission) member at $group and return [User, Membership].
     *
     * @return array{0: User, 1: Membership}
     */
    protected function addPlainMember(Group $root, Period $period, Group $group, array $userAttributes = []): array
    {
        $user = User::factory()->create($userAttributes);
        $role = $this->addRole($group, $period, 'Staf '.fake()->word(), ['permissions' => []]);
        $membership = $this->addMember($root, $period, $user, $group, [$role]);

        return [$user, $membership];
    }

    protected function workspaceUrl(Group $root, string $path = ''): string
    {
        return route('workspace.dashboard', ['organization' => $root->getKey()]).($path !== '' ? $path : '');
    }
}
