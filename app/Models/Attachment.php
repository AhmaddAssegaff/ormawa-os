<?php

namespace App\Models;

use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_id', 'period_id', 'name', 'file_url', 'category', 'visibility', 'uploaded_by_id', 'mime_type', 'file_size'])]
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    use HasUuids;

    public const VISIBILITIES = ['org_wide', 'group_only', 'restricted'];

    public const VISIBILITY_LABELS = [
        'org_wide' => 'Umum',
        'group_only' => 'Khusus Grup',
        'restricted' => 'Terbatas',
    ];

    public const CATEGORIES = ['AD/ART', 'LPJ', 'RAB', 'Notulensi', 'Proposal', 'Pedoman', 'Lainnya'];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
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

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    /** @return HasMany<AttachmentPermission, $this> */
    public function permissions(): HasMany
    {
        return $this->hasMany(AttachmentPermission::class);
    }

    public function visibilityLabel(): string
    {
        return self::VISIBILITY_LABELS[$this->visibility] ?? (string) $this->visibility;
    }

    public function extension(): string
    {
        $ext = pathinfo((string) $this->file_url, PATHINFO_EXTENSION);

        return $ext !== '' ? strtoupper($ext) : 'BERKAS';
    }

    public function humanSize(): string
    {
        $size = (int) ($this->file_size ?? 0);
        if ($size >= 1024 * 1024) {
            return round($size / (1024 * 1024), 1).' MB';
        }
        if ($size >= 1024) {
            return (int) round($size / 1024).' KB';
        }

        return $size.' B';
    }
}
