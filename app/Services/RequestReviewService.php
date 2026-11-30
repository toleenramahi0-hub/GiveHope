<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\ReviewDecision;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\AidRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin decisions on aid requests (FR-08, FR-09, BR-04, BR-06, BR-12).
 *
 * Each decision runs in one DB transaction that
 *   1. locks the request row and checks it is still pending,
 *   2. updates its status,
 *   3. inserts a request_reviews row,
 *   4. inserts an audit_logs row.
 * Either all four happen or none do.
 */
class RequestReviewService
{
    public function approve(AidRequest $aidRequest, User $admin, ?string $comments = null): AidRequest
    {
        return $this->decide($aidRequest, $admin, ReviewDecision::APPROVE, RequestStatus::APPROVED, $comments,
            function (AidRequest $r) {
                $r->rejection_reason = null;
                $r->admin_note = null;
            });
    }

    public function reject(AidRequest $aidRequest, User $admin, string $reason): AidRequest
    {
        return $this->decide($aidRequest, $admin, ReviewDecision::REJECT, RequestStatus::REJECTED, $reason,
            fn (AidRequest $r) => $r->rejection_reason = $reason);
    }

    public function requestInfo(AidRequest $aidRequest, User $admin, string $message): AidRequest
    {
        return $this->decide($aidRequest, $admin, ReviewDecision::NEED_INFO, RequestStatus::NEEDS_INFO, $message,
            fn (AidRequest $r) => $r->admin_note = $message);
    }

    private function decide(
        AidRequest $aidRequest,
        User $admin,
        ReviewDecision $decision,
        RequestStatus $newStatus,
        ?string $comments,
        callable $applyFields,
    ): AidRequest {
        return DB::transaction(function () use ($aidRequest, $admin, $decision, $newStatus, $comments, $applyFields) {
            /** @var AidRequest $locked */
            $locked = AidRequest::whereKey($aidRequest->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== RequestStatus::PENDING) {
                throw new InvalidStatusTransitionException(
                    'Only pending requests can be reviewed. This request is '.$locked->status->value.'.',
                    $locked->status->value,
                );
            }

            $from = $locked->status;
            $locked->status = $newStatus;
            $applyFields($locked);
            $locked->save();

            $review = $locked->reviews()->create([
                'admin_id' => $admin->id,
                'decision' => $decision,
                'comments' => $comments,
                'reviewed_at' => now(),
            ]);

            AuditLog::record($admin, 'request.'.$newStatus->value, $locked, [
                'from_status' => $from->value,
                'to_status' => $newStatus->value,
                'review_id' => $review->id,
                'comments' => $comments,
            ]);

            return $locked;
        });
    }
}
