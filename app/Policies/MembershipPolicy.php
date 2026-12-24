<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Membership;
use App\Models\User;
use App\Support\WorkspaceAccess;

class MembershipPolicy
{
    use WorkspaceAccess;

    public function create(User $user, Group $organization, ?Group $targetGroup = null): bool
    {
        if (! $this->hasPermissionIn($user, $organization, 'manage_members')) {
            return false;
        }

        // Group admins may only manage members within their subtree;
        // root admins manage everywhere.
        if ($targetGroup === null || $this->isRootAdminIn($user, $organization)) {
            return true;
        }

        return $this->canAdminister($user, $organization, $targetGroup)
            || $this->membershipsFor($user, $organization)
                ->contains(fn ($m) => $m->group && in_array($m->group->id, $targetGroup->ancestorIds(), true) && $m->hasWorkspacePermission('manage_members'));
    }

    public function update(User $user, Group $organization, Membership $membership): bool
    {
        return $this->create($user, $organization, $membership->group);
    }

    public function delete(User $user, Group $organization, Membership $membership): bool
    {
        if ($membership->period && ! $membership->period->isActive()) {
            return false;
        }

        return $this->create($user, $organization, $membership->group);
    }
}
