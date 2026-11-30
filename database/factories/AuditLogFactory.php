<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'admin_id' => User::factory()->admin(),
            'action' => 'request.approved',
            'target_type' => 'aid_request',
            'target_id' => fake()->numberBetween(1, 1000),
            'details' => ['from' => 'pending', 'to' => 'approved'],
        ];
    }
}
