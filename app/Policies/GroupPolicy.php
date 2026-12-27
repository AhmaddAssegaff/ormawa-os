<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;
use App\Support\WorkspaceAccess;

class GroupPolicy
{
    use WorkspaceAccess;

    public function viewAny(User $user, Group $organization): bool
    {
        return $user->membershipsInOrganization($organization)->isNotEmpty();
    }

    public function create(User $user, Group $organization, ?Group $parent = null): bool
    {
        $target = $parent ?? $organization;

        return $this->hasPermissionIn($user, $organization, 'manage_structure')
            && $this->canAdministerOrRoot($user, $organization, $target);
    }

    public function update(User $user, Group $group, Group $organization): bool
    {
        return $this->hasPermissionIn($user, $organization, 'manage_structure')
            && $this->canAdministerOrRoot($user, $organization, $group);
    }

    public function delete(User $user, Group $group, Group $organization): bool
    {
        return $this->update($user, $group, $organization);
    }

    private function canAdministerOrRoot(User $user, Group $organization, Group $target): bool
    {
        if ($this->isRootAdminIn($user, $organization)) {
            return true;
        }

        return $this->canAdminister($user, $organization, $target);
    }
}
