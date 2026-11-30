<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\SupportType;
use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AidRequest extends Model
{
    use HasFactory;

    /** Statuses in which a request still counts as "open" (used by the duplicate check). */
    public const OPEN_STATUSES = [
        RequestStatus::PENDING,
        RequestStatus::NEEDS_INFO,
        RequestStatus::APPROVED,
    ];

    /** Statuses in which the owner may still edit the request (BR-07). */
    public const EDITABLE_STATUSES = [
        RequestStatus::PENDING,
        RequestStatus::NEEDS_INFO,
    ];

    /** Statuses from which the owner may cancel. */
    public const CANCELLABLE_STATUSES = [
        RequestStatus::PENDING,
        RequestStatus::NEEDS_INFO,
        RequestStatus::APPROVED,
    ];

    /**
     * Only content fields are fillable. status, beneficiary_id, amount_raised,
     * possible_duplicate, rejection_reason and admin_note are set by services.
     */
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'support_type',
        'target_amount',
        'people_count',
        'general_location',
        'urgency',
    ];

    protected $attributes = [
        'status' => 'pending',
        'urgency' => 'medium',
        'amount_raised' => 0,
        'people_count' => 1,
        'possible_duplicate' => false,
    ];

    protected function casts(): array
    {
        return [
            'support_type' => SupportType::class,
            'urgency' => Urgency::class,
            'status' => RequestStatus::class,
            'target_amount' => 'decimal:2',
            'amount_raised' => 'decimal:2',
            'people_count' => 'integer',
            'possible_duplicate' => 'boolean',
        ];
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RequestDocument::class, 'request_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(RequestReview::class, 'request_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, self::CANCELLABLE_STATUSES, true);
    }

    public function scopeStatus(Builder $query, RequestStatus|string|null $status): Builder
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof RequestStatus ? $status->value : $status);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn ($s) => $s->value, self::OPEN_STATUSES));
    }
}
