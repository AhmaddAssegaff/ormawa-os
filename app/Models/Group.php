<?php

namespace App\Models;

use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['parent_id', 'name', 'abbreviation', 'description', 'invite_code', 'logo_url'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    use HasUuids;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'parent_id');
    }

    /** @return HasMany<Group, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Group::class, 'parent_id');
    }

    /** @return HasMany<Period, $this> */
    public function periods(): HasMany
    {
        return $this->hasMany(Period::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return HasMany<FunctionalRole, $this> */
    public function functionalRoles(): HasMany
    {
        return $this->hasMany(FunctionalRole::class);
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function root(): Group
    {
        $current = $this;
        $seen = [];
        while ($current->parent_id && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            $current = $current->parent ?? $current->fresh() ?? $current;
            if ($current->parent_id === null || ! $current->parent) {
                break;
            }
        }

        return $current;
    }

    /**
     * Ids from this group up to the root, including itself.
     *
     * @return array<int|string, string>
     */
    public function ancestorIds(): array
    {
        $ids = [$this->id];
        $current = $this;
        $seen = [$this->id => true];
        while ($current->parent_id && ! isset($seen[$current->parent_id])) {
            $seen[$current->parent_id] = true;
            $ids[] = $current->parent_id;
            $current = $current->parent;
            if ($current === null) {
                break;
            }
        }

        return $ids;
    }

    /** @return Collection<int, Group> */
    public function ancestors(): Collection
    {
        $result = collect();
        $current = $this->parent;
        $seen = [];
        while ($current && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            $result->push($current);
            $current = $current->parent;
        }

        return $result;
    }

    /** Path from root down to this group. */
    public function pathString(string $separator = ' → '): string
    {
        return $this->ancestors()
            ->reverse()
            ->push($this)
            ->pluck('name')
            ->implode($separator);
    }

    /** @return Collection<int, Group> Descendants excluding itself (BFS). */
    public function descendants(): Collection
    {
        $result = collect();
        $queue = $this->children()->get();
        $seen = [$this->id => true];
        while ($queue->isNotEmpty()) {
            $next = collect();
            foreach ($queue as $child) {
                if (isset($seen[$child->id])) {
                    continue;
                }
                $seen[$child->id] = true;
                $result->push($child);
                $next = $next->merge($child->children()->get());
            }
            $queue = $next;
        }

        return $result;
    }

    /** @return Collection<int, Group> Itself plus all descendants. */
    public function subtree(): Collection
    {
        return collect([$this])->merge($this->descendants());
    }

    /** @return array<int|string, string> */
    public function subtreeIds(): array
    {
        return $this->subtree()->pluck('id')->all();
    }

    public function isAncestorOf(Group $other): bool
    {
        return in_array($this->id, $other->ancestorIds(), true);
    }

    public function subtreeMemberCount(?Period $period = null): int
    {
        $period ??= Period::activeFor($this->root());

        return Membership::query()
            ->whereIn('group_id', $this->subtreeIds())
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->distinct('user_id')
            ->count('user_id');
    }
}
