<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Group;
use App\Models\User;
use App\Support\WorkspaceAccess;

class AttachmentPolicy
{
    use WorkspaceAccess;

    public function view(User $user, Attachment $attachment): bool
    {
        $group = $attachment->group;
        if (! $group) {
            return false;
        }
        $root = $group->root();
        $period = $attachment->period;

        if ($this->isRootAdminIn($user, $root, $period)) {
            return true;
        }

        if ($attachment->uploaded_by_id === $user->id) {
            return true;
        }

        return match ($attachment->visibility) {
            'org_wide' => $user->membershipsInOrganization($root)->isNotEmpty(),
            'group_only' => $this->canSeeGroupOnly($user, $attachment, $root, $period),
            'restricted' => $this->hasGrant($user, $attachment, $root, $period),
            default => false,
        };
    }

    public function create(User $user, Group $organization): bool
    {
        $active = \App\Models\Period::activeFor($organization);
        if (! $active) {
            return false;
        }

        return $this->hasPermissionIn($user, $organization, 'upload_documents', $active);
    }

    public function update(User $user, Attachment $attachment): bool
    {
        if (! $attachment->period?->isActive()) {
            return false;
        }

        return $this->canManage($user, $attachment);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $this->update($user, $attachment);
    }

    public function download(User $user, Attachment $attachment): bool
    {
        return $this->view($user, $attachment);
    }

    private function canSeeGroupOnly(User $user, Attachment $attachment, Group $root, $period): bool
    {
        $inOwningSubtree = $this->membershipsFor($user, $root, $period)
            ->contains(fn ($m) => $m->group && in_array($attachment->group_id, $m->group->ancestorIds(), true));

        return $inOwningSubtree || $this->hasGrant($user, $attachment, $root, $period);
    }

    private function canManage(User $user, Attachment $attachment): bool
    {
        $root = $attachment->group?->root();
        if (! $root) {
            return false;
        }
        $period = $attachment->period;

        if ($attachment->uploaded_by_id === $user->id) {
            return true;
        }
        if ($this->isRootAdminIn($user, $root, $period)) {
            return true;
        }
        if ($this->hasPermissionIn($user, $root, 'manage_documents', $period)) {
            return true;
        }
        if ($attachment->group && $this->canAdminister($user, $root, $attachment->group, $period)) {
            return true;
        }

        return $this->hasGrant($user, $attachment, $root, $period, 'edit');
    }

    /**
     * Explicit attachment_permissions grants. $minimumLevel 'view' accepts
     * view or edit grants; 'edit' requires edit.
     */
    private function hasGrant(User $user, Attachment $attachment, Group $root, $period, string $minimumLevel = 'view'): bool
    {
        $permissions = $attachment->relationLoaded('permissions')
            ? $attachment->permissions
            : $attachment->permissions()->get();

        $memberships = $this->membershipsFor($user, $root, $period);
        $userGroupIds = $memberships->pluck('group_id')->all();
        $userRoleIds = $memberships->flatMap(fn ($m) => $m->functionalRoles->pluck('id'))->unique()->all();

        // Group targets also match descendants of the target group.
        $groupTargetIds = [];
        foreach ($permissions->whereNotNull('target_group_id') as $perm) {
            $target = $perm->target_group_id;
            foreach ($userGroupIds as $gid) {
                $g = \App\Models\Group::find($gid);
                if ($g && in_array($target, $g->ancestorIds(), true)) {
                    $groupTargetIds[] = $target;
                    break;
                }
            }
        }

        return $permissions->contains(function ($perm) use ($user, $userGroupIds, $userRoleIds, $groupTargetIds, $minimumLevel) {
            if ($minimumLevel === 'edit' && $perm->access_level !== 'edit') {
                return false;
            }
            if ($perm->target_user_id && $perm->target_user_id === $user->id) {
                return true;
            }
            if ($perm->target_role_id && in_array($perm->target_role_id, $userRoleIds, true)) {
                return true;
            }

            return $perm->target_group_id && in_array($perm->target_group_id, $groupTargetIds, true);
        });
    }
}
