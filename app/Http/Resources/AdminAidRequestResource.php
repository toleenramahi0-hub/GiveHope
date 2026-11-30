<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Admin view of a request: everything the owner sees, plus the duplicate
 * flag, the beneficiary's contact details and the review history.
 *
 * @mixin \App\Models\AidRequest
 */
class AdminAidRequestResource extends AidRequestResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'possible_duplicate' => $this->possible_duplicate,
            'beneficiary' => $this->whenLoaded('beneficiary', fn () => [
                'id' => $this->beneficiary->id,
                'name' => $this->beneficiary->name,
                'email' => $this->beneficiary->email,
                'phone' => $this->beneficiary->phone,
                'status' => $this->beneficiary->status?->value,
            ]),
            'reviews' => RequestReviewResource::collection($this->whenLoaded('reviews')),
        ]);
    }
}
