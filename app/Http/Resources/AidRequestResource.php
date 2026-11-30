<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The beneficiary's own view of a request. Admin-only fields
 * (possible_duplicate, review history, beneficiary contact) are left out;
 * see AdminAidRequestResource for those.
 *
 * @mixin \App\Models\AidRequest
 */
class AidRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'category_id' => $this->category_id,
            'support_type' => $this->support_type?->value,
            'target_amount' => $this->target_amount,
            'amount_raised' => $this->amount_raised,
            'people_count' => $this->people_count,
            'general_location' => $this->general_location,
            'urgency' => $this->urgency?->value,
            'status' => $this->status?->value,
            'rejection_reason' => $this->rejection_reason,
            'admin_note' => $this->admin_note,
            'documents' => RequestDocumentResource::collection($this->whenLoaded('documents')),
            'documents_count' => $this->whenCounted('documents'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
