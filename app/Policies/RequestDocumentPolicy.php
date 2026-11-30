<?php

namespace App\Policies;

use App\Models\RequestDocument;
use App\Models\User;

class RequestDocumentPolicy
{
    /** Only the request's owner and admins may download a document. */
    public function download(User $user, RequestDocument $document): bool
    {
        return $user->isAdmin() || $document->aidRequest?->beneficiary_id === $user->id;
    }
}
