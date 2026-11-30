<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One request class for the three admin decisions; the required field
 * depends on the route:
 *   approve       -> comments (optional)
 *   reject        -> reason   (required)
 *   request-info  -> message  (required)
 */
class ReviewDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('review', $this->route('aidRequest')) ?? false;
    }

    public function rules(): array
    {
        return match (true) {
            $this->routeIs('admin.requests.reject') => [
                'reason' => ['required', 'string', 'min:5', 'max:2000'],
            ],
            $this->routeIs('admin.requests.request-info') => [
                'message' => ['required', 'string', 'min:5', 'max:2000'],
            ],
            default => [
                'comments' => ['nullable', 'string', 'max:2000'],
            ],
        };
    }
}
