<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AidRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AidRequestPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::BENEFICIARY;
    }

    /** The owner and admins can see the full request (documents, notes). */
    public function view(User $user, AidRequest $aidRequest): bool
    {
        return $user->isAdmin() || $this->owns($user, $aidRequest);
    }

    /** BR-07: only the owner, and only while pending or needs_info. */
    public function update(User $user, AidRequest $aidRequest): Response
    {
        if (! $this->owns($user, $aidRequest)) {
            return Response::deny('You can only edit your own requests.');
        }

        return $aidRequest->isEditable()
            ? Response::allow()
            : Response::deny('This request can no longer be edited (status: '.$aidRequest->status->value.').');
    }

    public function uploadDocuments(User $user, AidRequest $aidRequest): Response
    {
        return $this->update($user, $aidRequest);
    }

    public function cancel(User $user, AidRequest $aidRequest): Response
    {
        if (! $this->owns($user, $aidRequest)) {
            return Response::deny('You can only cancel your own requests.');
        }

        return $aidRequest->isCancellable()
            ? Response::allow()
            : Response::deny('This request cannot be cancelled (status: '.$aidRequest->status->value.').');
    }

    /** Supporting documents: owner or admin only. */
    public function viewDocuments(User $user, AidRequest $aidRequest): bool
    {
        return $this->view($user, $aidRequest);
    }

    /** Admin review actions (Phase 3). */
    public function review(User $user, AidRequest $aidRequest): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, AidRequest $aidRequest): bool
    {
        return $aidRequest->beneficiary_id === $user->id;
    }
}
