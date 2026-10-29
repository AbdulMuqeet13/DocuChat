<?php

namespace Database\Factories;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'feature' => AiFeature::Chat,
            'provider' => 'anthropic',
            'model' => 'test-chat-model',
            'input_tokens' => fake()->numberBetween(500, 4000),
            'output_tokens' => fake()->numberBetween(50, 600),
            'estimated_cost_usd' => fake()->randomFloat(6, 0.0001, 0.05),
            'duration_ms' => fake()->numberBetween(300, 6000),
            'status' => AiCallStatus::Success,
            'created_at' => now(),
        ];
    }

    /**
     * A call that cost a specific amount.
     */
    public function costing(float $usd): static
    {
        return $this->state(fn (array $attributes) => [
            'estimated_cost_usd' => $usd,
        ]);
    }
}
