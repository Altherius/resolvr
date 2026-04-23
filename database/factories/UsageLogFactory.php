<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\UsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageLog>
 */
class UsageLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'conversation_id' => null,
            'message_id' => null,
            'model' => 'claude-opus-4-7',
            'input_tokens' => fake()->numberBetween(100, 2000),
            'output_tokens' => fake()->numberBetween(50, 1000),
            'cache_creation_input_tokens' => 0,
            'cache_read_input_tokens' => fake()->numberBetween(0, 5000),
            'created_at' => now(),
        ];
    }
}
