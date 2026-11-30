<?php

namespace App\Http\Requests;

use App\Enums\SupportType;
use App\Enums\Urgency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAidRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role is checked by the route's role:beneficiary middleware
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'support_type' => ['required', Rule::enum(SupportType::class)],
            'target_amount' => [
                Rule::requiredIf(fn () => $this->input('support_type') === SupportType::FINANCIAL->value),
                'nullable', 'numeric', 'min:1', 'max:1000000',
            ],
            'people_count' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'general_location' => ['nullable', 'string', 'max:255'],
            'urgency' => ['nullable', Rule::enum(Urgency::class)],
            // "status" is intentionally absent: a new request is always pending.
        ];
    }

    public function messages(): array
    {
        return [
            'target_amount.required' => 'A target amount is required for financial support requests.',
        ];
    }
}
