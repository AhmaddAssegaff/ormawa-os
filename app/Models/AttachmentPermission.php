<?php

namespace App\Models;

use Database\Factories\AttachmentPermissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['attachment_id', 'target_group_id', 'target_role_id', 'target_user_id', 'access_level'])]
class AttachmentPermission extends Model
{
    /** @use HasFactory<AttachmentPermissionFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    public function targetGroup(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'target_group_id');
    }

    public function targetRole(): BelongsTo
    {
        return $this->belongsTo(FunctionalRole::class, 'target_role_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
