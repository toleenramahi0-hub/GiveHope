<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RequestDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /** GET /api/documents/{id}/download — owner or admin only. */
    public function download(RequestDocument $document): StreamedResponse
    {
        $this->authorize('download', $document);

        $disk = Storage::disk(RequestDocument::DISK);
        abort_unless($disk->exists($document->file_path), 404, 'File not found.');

        return $disk->download($document->file_path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }
}
