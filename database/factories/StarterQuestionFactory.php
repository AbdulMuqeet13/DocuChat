<?php

namespace Database\Factories;

use App\Models\StarterQuestion;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StarterQuestion>
 */
class StarterQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'question' => rtrim(fake()->sentence(6), '.').'?',
            'position' => 0,
        ];
    }
}
