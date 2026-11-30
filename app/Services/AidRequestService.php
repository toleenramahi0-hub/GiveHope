<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Enums\SupportType;
use App\Models\AidRequest;
use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AidRequestService
{
    /**
     * Create a request for a beneficiary. Status is always pending (never
     * taken from input). If the beneficiary already has an open request in
     * the same category the new one is flagged possible_duplicate — it is
     * never rejected automatically (BR-03).
     */
    public function create(User $beneficiary, array $data): AidRequest
    {
        $aidRequest = new AidRequest($data);
        $aidRequest->beneficiary_id = $beneficiary->id;
        $aidRequest->status = RequestStatus::PENDING;
        $this->normaliseAmount($aidRequest);

        $aidRequest->possible_duplicate = AidRequest::query()
            ->where('beneficiary_id', $beneficiary->id)
            ->where('category_id', $aidRequest->category_id)
            ->open()
            ->exists();

        $aidRequest->save();

        return $aidRequest;
    }

    /**
     * Owner edit. Editing a needs_info request sends it back to pending so
     * an admin reviews it again.
     */
    public function update(AidRequest $aidRequest, array $data): AidRequest
    {
        $aidRequest->fill($data);
        $this->normaliseAmount($aidRequest);

        if ($aidRequest->status === RequestStatus::NEEDS_INFO) {
            $aidRequest->status = RequestStatus::PENDING;
        }

        $aidRequest->save();

        return $aidRequest;
    }

    public function cancel(AidRequest $aidRequest): AidRequest
    {
        $aidRequest->status = RequestStatus::CANCELLED;
        $aidRequest->save();

        return $aidRequest;
    }

    /**
     * Store uploaded files on the private disk under documents/{request_id}/.
     *
     * @param  array<UploadedFile>  $files
     * @return Collection<int, RequestDocument>
     */
    public function storeDocuments(AidRequest $aidRequest, array $files): Collection
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($aidRequest, $files, &$stored) {
                return collect($files)->map(function (UploadedFile $file) use ($aidRequest, &$stored) {
                    $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
                    $path = $file->storeAs('documents/'.$aidRequest->id, $name, RequestDocument::DISK);
                    $stored[] = $path;

                    return $aidRequest->documents()->create([
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size' => $file->getSize(),
                        'uploaded_at' => now(),
                    ]);
                });
            });
        } catch (\Throwable $e) {
            // Don't leave orphan files behind if the DB insert failed.
            Storage::disk(RequestDocument::DISK)->delete($stored);
            throw $e;
        }
    }

    private function normaliseAmount(AidRequest $aidRequest): void
    {
        if ($aidRequest->support_type !== SupportType::FINANCIAL) {
            $aidRequest->target_amount = null;
        }
    }
}
