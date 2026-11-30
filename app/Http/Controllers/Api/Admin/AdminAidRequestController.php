<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewDecisionRequest;
use App\Http\Resources\AdminAidRequestResource;
use App\Models\AidRequest;
use App\Services\RequestReviewService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class AdminAidRequestController extends Controller
{
    public function __construct(private readonly RequestReviewService $reviews) {}

    /** GET /api/admin/requests?status=&category=&duplicate=&per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'category' => ['nullable', 'string', 'max:100'], // id or slug
            'duplicate' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AidRequest::query()
            ->with(['category', 'beneficiary'])
            ->withCount('documents')
            ->status($filters['status'] ?? null);

        if (! empty($filters['category'])) {
            $category = $filters['category'];
            $query->whereHas('category', fn ($q) => ctype_digit($category)
                ? $q->whereKey((int) $category)
                : $q->where('slug', $category));
        }

        if (array_key_exists('duplicate', $filters) && $filters['duplicate'] !== null) {
            $query->where('possible_duplicate', $request->boolean('duplicate'));
        }

        // Oldest pending first is the natural review queue order.
        $query->orderBy('created_at')->orderBy('id');

        return AdminAidRequestResource::collection($query->paginate($filters['per_page'] ?? 15));
    }

    /** GET /api/admin/requests/{id} */
    public function show(AidRequest $aidRequest): AdminAidRequestResource
    {
        return new AdminAidRequestResource($aidRequest->load([
            'category',
            'beneficiary',
            'documents',
            'reviews' => fn ($q) => $q->with('admin')->orderByDesc('reviewed_at')->orderByDesc('id'),
        ]));
    }

    /** POST /api/admin/requests/{id}/approve */
    public function approve(ReviewDecisionRequest $request, AidRequest $aidRequest): AdminAidRequestResource
    {
        $updated = $this->reviews->approve($aidRequest, $request->user(), $request->validated('comments'));

        return $this->show($updated);
    }

    /** POST /api/admin/requests/{id}/reject  {reason} */
    public function reject(ReviewDecisionRequest $request, AidRequest $aidRequest): AdminAidRequestResource
    {
        $updated = $this->reviews->reject($aidRequest, $request->user(), $request->validated('reason'));

        return $this->show($updated);
    }

    /** POST /api/admin/requests/{id}/request-info  {message} */
    public function requestInfo(ReviewDecisionRequest $request, AidRequest $aidRequest): AdminAidRequestResource
    {
        $updated = $this->reviews->requestInfo($aidRequest, $request->user(), $request->validated('message'));

        return $this->show($updated);
    }
}
