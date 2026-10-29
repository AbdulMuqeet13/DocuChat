<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'brand_color' => fake()->hexColor(),
            'assistant_name' => $name.' Assistant',
            'welcome_message' => 'Hi! Ask me anything about '.$name.'.',
            'allowed_domains' => [],
            'is_sample' => false,
        ];
    }

    /**
     * Indicate that the workspace is part of the seeded demo data.
     */
    public function sample(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_sample' => true,
        ]);
    }
}
