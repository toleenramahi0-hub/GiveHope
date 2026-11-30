<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Append-only record of admin decisions (BR-12). Rows are never updated.
 */
class AuditLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'admin_id',
        'action',
        'target_type',
        'target_id',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public static function record(User $admin, string $action, Model $target, array $details = []): self
    {
        return self::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'target_type' => Str::snake(class_basename($target)), // e.g. aid_request
            'target_id' => $target->getKey(),
            'details' => $details,
        ]);
    }
}
