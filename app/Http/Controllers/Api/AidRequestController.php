<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAidRequestRequest;
use App\Http\Requests\UpdateAidRequestRequest;
use App\Http\Requests\UploadRequestDocumentsRequest;
use App\Http\Resources\AidRequestResource;
use App\Http\Resources\RequestDocumentResource;
use App\Models\AidRequest;
use App\Services\AidRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AidRequestController extends Controller
{
    public function __construct(private readonly AidRequestService $service) {}

    /** GET /api/my/requests?status= */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::enum(RequestStatus::class)]]);

        $requests = $request->user()->aidRequests()
            ->with('category')
            ->withCount('documents')
            ->status($request->query('status'))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return AidRequestResource::collection($requests);
    }

    /** POST /api/requests */
    public function store(StoreAidRequestRequest $request): JsonResponse
    {
        $aidRequest = $this->service->create($request->user(), $request->validated());

        return (new AidRequestResource($aidRequest->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    /** GET /api/requests/{id} — owner or admin */
    public function show(AidRequest $aidRequest): AidRequestResource
    {
        $this->authorize('view', $aidRequest);

        return new AidRequestResource($aidRequest->load(['category', 'documents']));
    }

    /** PUT /api/requests/{id} */
    public function update(UpdateAidRequestRequest $request, AidRequest $aidRequest): AidRequestResource
    {
        // Authorised in UpdateAidRequestRequest::authorize (before validation).
        $aidRequest = $this->service->update($aidRequest, $request->validated());

        return new AidRequestResource($aidRequest->load(['category', 'documents']));
    }

    /** POST /api/requests/{id}/cancel */
    public function cancel(AidRequest $aidRequest): AidRequestResource
    {
        $this->authorize('cancel', $aidRequest);

        return new AidRequestResource($this->service->cancel($aidRequest)->load('category'));
    }

    /** POST /api/requests/{id}/documents (multipart, documents[]) */
    public function uploadDocuments(UploadRequestDocumentsRequest $request, AidRequest $aidRequest): JsonResponse
    {
        // Authorised in UploadRequestDocumentsRequest::authorize (before validation).
        $documents = $this->service->storeDocuments($aidRequest, $request->file('documents'));

        return RequestDocumentResource::collection($documents)->response()->setStatusCode(201);
    }
}
