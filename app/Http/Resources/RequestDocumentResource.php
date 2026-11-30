<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The storage path is never exposed; files are fetched through the
 * authorised download endpoint only.
 *
 * @mixin \App\Models\RequestDocument
 */
class RequestDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'uploaded_at' => $this->uploaded_at?->toIso8601String(),
            'download_url' => url('/api/documents/'.$this->id.'/download'),
        ];
    }
}
