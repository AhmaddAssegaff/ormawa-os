<?php

namespace App\Models;

use Database\Factories\FunctionalRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['group_id', 'period_id', 'role_name', 'jobdesc', 'is_group_admin', 'permissions'])]
class FunctionalRole extends Model
{
    /** @use HasFactory<FunctionalRoleFactory> */
    use HasFactory;

    use HasUuids;

    /** Table has updated_at only (no created_at). */
    public const CREATED_AT = null;

    /** Canonical workspace permission keys. */
    public const PERMISSIONS = [
        'manage_structure',
        'manage_members',
        'upload_documents',
        'manage_documents',
        'manage_permissions',
        'handover',
    ];

    public const PERMISSION_LABELS = [
        'manage_structure' => 'Kelola Struktur',
        'manage_members' => 'Kelola Anggota',
        'upload_documents' => 'Unggah Dokumen',
        'manage_documents' => 'Kelola Dokumen',
        'manage_permissions' => 'Atur Hak Akses',
        'handover' => 'Serah Terima Jabatan',
    ];

    protected function casts(): array
    {
        return [
            'is_group_admin' => 'boolean',
            'permissions' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /** @return BelongsToMany<Membership, $this> */
    public function memberships(): BelongsToMany
    {
        return $this->belongsToMany(Membership::class, 'membership_roles')
            ->withPivot('id', 'assigned_at');
    }

    public function hasPermission(string $key): bool
    {
        if ($this->is_group_admin && str_starts_with($key, 'manage_')) {
            return true;
        }

        return in_array($key, $this->permissions ?? [], true);
    }
}
