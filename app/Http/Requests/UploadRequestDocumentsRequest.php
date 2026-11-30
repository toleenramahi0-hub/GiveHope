<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadRequestDocumentsRequest extends FormRequest
{
    public const MAX_KB = 5120; // 5 MB per file

    /** Owner only, while the request is still editable (AidRequestPolicy::uploadDocuments). */
    public function authorize(): Response
    {
        return Gate::inspect('uploadDocuments', $this->route('aidRequest'));
    }

    /**
     * Send files as multipart/form-data under "documents[]" (one or more).
     * A single "document" field is also accepted.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->hasFile('documents') && $this->hasFile('document')) {
            $this->files->set('documents', [$this->file('document')]);
        }
    }

    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'documents.*.mimes' => 'Each document must be a PDF, JPG or PNG file.',
            'documents.*.max' => 'Each document may not be larger than 5 MB.',
        ];
    }
}
