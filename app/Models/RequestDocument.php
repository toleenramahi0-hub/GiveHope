<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestDocument extends Model
{
    use HasFactory;

    /** Documents live on the private disk; they are never publicly reachable. */
    public const DISK = 'local';

    public $timestamps = false;

    protected $fillable = [
        'original_name',
        'file_path',
        'mime_type',
        'size',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function aidRequest(): BelongsTo
    {
        return $this->belongsTo(AidRequest::class, 'request_id');
    }
}
