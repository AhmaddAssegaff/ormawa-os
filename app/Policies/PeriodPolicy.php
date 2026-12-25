<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Period;
use App\Models\User;
use App\Support\WorkspaceAccess;

class PeriodPolicy
{
    use WorkspaceAccess;

    public function handover(User $user, Group $organization, ?Period $period = null): bool
    {
        return $this->isKetuaUmumIn($user, $organization, $period);
    }
}
