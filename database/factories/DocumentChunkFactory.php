<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentChunk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentChunk>
 */
class DocumentChunkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $content = fake()->paragraph();

        return [
            'document_id' => Document::factory(),
            'workspace_id' => fn (array $attributes) => Document::query()->whereKey($attributes['document_id'])->value('workspace_id'),
            'chunk_index' => 0,
            'page_number' => null,
            'content' => $content,
            'token_count' => (int) ceil(mb_strlen($content) / 4),
            'embedding' => null,
            'embedding_model' => null,
        ];
    }
}
