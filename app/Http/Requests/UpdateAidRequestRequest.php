<?php

namespace App\Http\Requests;

use App\Enums\SupportType;
use App\Enums\Urgency;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAidRequestRequest extends FormRequest
{
    /** Ownership + editable status (AidRequestPolicy::update), checked before validation. */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('aidRequest'));
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'support_type' => ['sometimes', 'required', Rule::enum(SupportType::class)],
            'target_amount' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:1000000'],
            'people_count' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000'],
            'general_location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'urgency' => ['sometimes', 'nullable', Rule::enum(Urgency::class)],
        ];
    }

    /**
     * After merging the edit into the stored request, a financial request
     * must still have a target amount.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $aidRequest = $this->route('aidRequest');
                $type = $this->input('support_type', $aidRequest?->support_type?->value);
                $amount = $this->exists('target_amount')
                    ? $this->input('target_amount')
                    : $aidRequest?->target_amount;

                if ($type === SupportType::FINANCIAL->value && ($amount === null || $amount === '')) {
                    $validator->errors()->add('target_amount', 'A target amount is required for financial support requests.');
                }
            },
        ];
    }
}
