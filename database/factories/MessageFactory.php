<?php

namespace Database\Factories;

use App\Enums\MessageRole;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'role' => MessageRole::User,
            'content' => fake()->paragraph(),
            'model' => null,
            'input_tokens' => null,
            'output_tokens' => null,
            'cache_creation_input_tokens' => null,
            'cache_read_input_tokens' => null,
            'stop_reason' => null,
        ];
    }

    public function fromAssistant(): static
    {
        return $this->state(fn () => [
            'role' => MessageRole::Assistant,
            'model' => 'claude-opus-4-7',
            'input_tokens' => fake()->numberBetween(100, 2000),
            'output_tokens' => fake()->numberBetween(50, 1000),
            'cache_creation_input_tokens' => 0,
            'cache_read_input_tokens' => fake()->numberBetween(0, 5000),
            'stop_reason' => 'end_turn',
        ]);
    }
}
