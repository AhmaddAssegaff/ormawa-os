<?php

namespace App\Policies;

use App\Models\FunctionalRole;
use App\Models\Group;
use App\Models\User;
use App\Support\WorkspaceAccess;

class FunctionalRolePolicy
{
    use WorkspaceAccess;

    public function create(User $user, Group $organization, ?Group $group = null): bool
    {
        return $this->canManage($user, $organization, $group);
    }

    public function update(User $user, FunctionalRole $role, Group $organization): bool
    {
        return $this->canManage($user, $organization, $role->group);
    }

    public function delete(User $user, FunctionalRole $role, Group $organization): bool
    {
        return $this->canManage($user, $organization, $role->group);
    }

    private function canManage(User $user, Group $organization, ?Group $group): bool
    {
        if (! $this->hasPermissionIn($user, $organization, 'manage_structure')) {
            return false;
        }

        if ($group === null || $this->isRootAdminIn($user, $organization)) {
            return true;
        }

        return $this->canAdminister($user, $organization, $group);
    }
}
