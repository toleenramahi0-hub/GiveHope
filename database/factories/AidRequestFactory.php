<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Enums\SupportType;
use App\Enums\Urgency;
use App\Models\AidRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AidRequest>
 */
class AidRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'beneficiary_id' => User::factory()->beneficiary(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'support_type' => SupportType::FINANCIAL,
            'target_amount' => fake()->randomFloat(2, 100, 5000),
            'amount_raised' => 0,
            'people_count' => fake()->numberBetween(1, 8),
            'general_location' => fake()->city(),
            'urgency' => fake()->randomElement(Urgency::cases()),
            'status' => RequestStatus::PENDING,
            'possible_duplicate' => false,
        ];
    }

    public function status(RequestStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function approved(): static
    {
        return $this->status(RequestStatus::APPROVED);
    }

    public function needsInfo(): static
    {
        return $this->state(fn () => [
            'status' => RequestStatus::NEEDS_INFO,
            'admin_note' => 'Please upload a recent medical report.',
        ]);
    }

    public function goods(): static
    {
        return $this->state(fn () => ['support_type' => SupportType::GOODS, 'target_amount' => null]);
    }
}
