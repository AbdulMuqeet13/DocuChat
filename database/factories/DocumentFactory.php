<?php

namespace Database\Factories;

use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(3, false);

        return [
            'workspace_id' => Workspace::factory(),
            'source_type' => DocumentSourceType::Upload,
            'title' => rtrim($title, '.'),
            'original_filename' => str_replace(' ', '-', strtolower(rtrim($title, '.'))).'.txt',
            'storage_path' => null,
            'mime_type' => 'text/plain',
            'size_bytes' => fake()->numberBetween(1_000, 200_000),
            'status' => DocumentStatus::Ready,
            'chunk_count' => 0,
            'processed_at' => now(),
        ];
    }

    public function queued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Queued,
            'processed_at' => null,
        ]);
    }

    public function failed(string $message = 'We could not read any text from this file.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Failed,
            'error_message' => $message,
            'processed_at' => null,
        ]);
    }

    public function webPage(string $url = 'https://example.com/about'): static
    {
        return $this->state(fn (array $attributes) => [
            'source_type' => DocumentSourceType::Url,
            'source_url' => $url,
            'original_filename' => null,
            'mime_type' => 'text/html',
        ]);
    }
}
