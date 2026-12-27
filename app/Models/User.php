<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasUuids;
    use Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Distinct root groups (organizations) this user belongs to,
     * derived by walking ancestors of each membership group.
     *
     * @return EloquentCollection<int, Group>
     */
    public function organizations(): EloquentCollection
    {
        $rootIds = $this->memberships()
            ->with('group.parent')
            ->get()
            ->map(fn (Membership $m) => $m->group?->root()->id)
            ->filter()
            ->unique()
            ->values();

        if ($rootIds->isEmpty()) {
            return new EloquentCollection;
        }

        return Group::query()->whereIn('id', $rootIds)->get()
            ->sortBy(fn (Group $g) => $rootIds->search($g->id))
            ->values();
    }

    public function firstOrganization(): ?Group
    {
        return $this->organizations()->first();
    }

    /**
     * Memberships inside one organization (root subtree), optionally
     * restricted to one period (defaults to the active period).
     *
     * @return EloquentCollection<int, Membership>
     */
    public function membershipsIn(Group $organization, ?Period $period = null): EloquentCollection
    {
        $rootId = $organization->isRoot() ? $organization->id : $organization->root()->id;
        $period ??= Period::activeFor($organization);

        return $this->memberships()
            ->with(['group', 'functionalRoles'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->get()
            ->filter(fn (Membership $m) => $m->group?->root()->id === $rootId)
            ->values();
    }

    /** All memberships whose group root is the given organization (any period). */
    public function membershipsInOrganization(Group $organization): EloquentCollection
    {
        $rootId = $organization->isRoot() ? $organization->id : $organization->root()->id;

        return $this->memberships()
            ->with(['group', 'functionalRoles'])
            ->get()
            ->filter(fn (Membership $m) => $m->group?->root()->id === $rootId)
            ->values();
    }

    public function hasWorkspacePermissionIn(Group $organization, string $key, ?Period $period = null): bool
    {
        return $this->membershipsIn($organization, $period)
            ->contains(fn (Membership $m) => $m->hasWorkspacePermission($key));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($parts)->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }
}
