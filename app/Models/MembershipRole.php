<?php

namespace App\Models;

use Database\Factories\MembershipRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['membership_id', 'functional_role_id', 'assigned_at'])]
class MembershipRole extends Pivot
{
    /** @use HasFactory<MembershipRoleFactory> */
    use HasFactory;

    use HasUuids;

    protected $table = 'membership_roles';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function functionalRole(): BelongsTo
    {
        return $this->belongsTo(FunctionalRole::class);
    }
}
