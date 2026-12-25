<?php

namespace App\Support;

use App\Models\Group;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Collection;

trait WorkspaceAccess
{
    /** @return Collection<int, \App\Models\Membership> memberships in org for a period (default active). */
    protected function membershipsFor(User $user, Group $organization, ?Period $period = null): Collection
    {
        return $user->membershipsIn($organization, $period);
    }

    protected function isRootAdminIn(User $user, Group $organization, ?Period $period = null): bool
    {
        return $this->membershipsFor($user, $organization, $period)
            ->contains(fn ($m) => $m->isRootAdmin());
    }

    protected function isKetuaUmumIn(User $user, Group $organization, ?Period $period = null): bool
    {
        return $this->membershipsFor($user, $organization, $period)
            ->contains(fn ($m) => $m->isKetuaUmum());
    }

    protected function hasPermissionIn(User $user, Group $organization, string $key, ?Period $period = null): bool
    {
        return $this->membershipsFor($user, $organization, $period)
            ->contains(fn ($m) => $m->hasWorkspacePermission($key));
    }

    protected function canAdminister(User $user, Group $organization, Group $target, ?Period $period = null): bool
    {
        return $this->membershipsFor($user, $organization, $period)
            ->contains(fn ($m) => $m->canAdministerGroup($target));
    }
}
