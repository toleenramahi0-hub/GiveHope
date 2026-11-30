<?php

namespace Database\Factories;

use App\Enums\ReviewDecision;
use App\Models\AidRequest;
use App\Models\RequestReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestReview>
 */
class RequestReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_id' => AidRequest::factory(),
            'admin_id' => User::factory()->admin(),
            'decision' => ReviewDecision::APPROVE,
            'comments' => fake()->sentence(),
            'reviewed_at' => now(),
        ];
    }
}
