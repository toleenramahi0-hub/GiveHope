<?php

namespace Database\Factories;

use App\Models\AidRequest;
use App\Models\RequestDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestDocument>
 */
class RequestDocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_id' => AidRequest::factory(),
            'original_name' => 'report.pdf',
            'file_path' => fn (array $a) => 'documents/'.$a['request_id'].'/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_at' => now(),
        ];
    }
}
