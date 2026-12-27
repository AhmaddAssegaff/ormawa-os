<?php

namespace App\Models;

use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['user_id', 'group_id', 'period_id', 'joined_at'])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /** @return BelongsToMany<FunctionalRole, $this> */
    public function functionalRoles(): BelongsToMany
    {
        return $this->belongsToMany(FunctionalRole::class, 'membership_roles')
            ->using(MembershipRole::class)
            ->withPivot('id', 'assigned_at')
            ->withTimestamps(false, false);
    }

    /** Roles that apply to this membership's period (null period = legacy, matches all). */
    private function applicableRoles(): \Illuminate\Support\Collection
    {
        return $this->functionalRoles->filter(function (FunctionalRole $role) {
            return $role->period_id === null || $role->period_id === $this->period_id;
        });
    }

    private function roleAppliesToMySubtree(FunctionalRole $role): bool
    {
        if (! $this->group) {
            return false;
        }

        return in_array($role->group_id, $this->group->ancestorIds(), true);
    }

    public function isGroupAdmin(): bool
    {
        return $this->applicableRoles()->contains(
            fn (FunctionalRole $role) => $role->is_group_admin && $this->roleAppliesToMySubtree($role)
        );
    }

    public function isRootAdmin(): bool
    {
        $rootId = $this->group?->root()->id;

        return $this->applicableRoles()->contains(
            fn (FunctionalRole $role) => $role->is_group_admin && $role->group_id === $rootId
        );
    }

    public function isKetuaUmum(): bool
    {
        $rootId = $this->group?->root()->id;

        return $this->applicableRoles()->contains(
            fn (FunctionalRole $role) => $role->group_id === $rootId
                && in_array('handover', $role->permissions ?? [], true)
        );
    }

    public function hasWorkspacePermission(string $key): bool
    {
        if ($this->isRootAdmin() && $key !== 'handover') {
            return true;
        }

        return $this->applicableRoles()->contains(
            fn (FunctionalRole $role) => $this->roleAppliesToMySubtree($role) && $role->hasPermission($key)
        );
    }

    /** Whether this membership sits at or above the given group (admin scope check). */
    public function canAdministerGroup(Group $group): bool
    {
        return $this->applicableRoles()->contains(
            fn (FunctionalRole $role) => $role->is_group_admin
                && in_array($role->group_id, $group->ancestorIds(), true)
                && $this->roleAppliesToMySubtree($role)
        );
    }
}
