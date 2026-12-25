<?php

namespace App\Models;

use Database\Factories\PeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_id', 'name', 'start_time', 'end_time', 'is_active'])]
class Period extends Model
{
    /** @use HasFactory<PeriodFactory> */
    use HasFactory;

    use HasUuids;

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /** @return HasMany<FunctionalRole, $this> */
    public function functionalRoles(): HasMany
    {
        return $this->hasMany(FunctionalRole::class);
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public static function activeFor(Group $group): ?Period
    {
        $rootId = $group->isRoot() ? $group->id : $group->root()->id;

        return static::query()
            ->where('group_id', $rootId)
            ->where('is_active', true)
            ->orderByDesc('start_time')
            ->first()
            // Legacy fallback: periods stored directly on a child group.
            ?? static::query()
                ->where('group_id', $group->id)
                ->where('is_active', true)
                ->orderByDesc('start_time')
                ->first();
    }

    /** @param Builder<Period> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @param Builder<Period> $query */
    public function scopeForRoot(Builder $query, Group $root): Builder
    {
        $rootId = $root->isRoot() ? $root->id : $root->root()->id;

        return $query->where('group_id', $rootId);
    }
}
