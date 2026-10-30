<?php

namespace App\Services\Chat;

use App\Models\DocumentChunk;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiException;
use App\Services\VectorStore\VectorStore;

/**
 * Finds the passages of a workspace's documents most relevant to a question.
 */
class Retriever
{
    public function __construct(
        private AiManager $ai,
        private VectorStore $vectors,
    ) {}

    /**
     * @return array{passages: list<RetrievedPassage>, top_score: float|null}
     *
     * @throws AiException
     */
    public function retrieve(Workspace $workspace, string $query): array
    {
        $embeddings = $this->ai->embeddings()->embed([$query]);

        $matches = $this->vectors->search(
            $workspace->id,
            $embeddings->vectors[0],
            $embeddings->model,
            (int) config('chat.top_k'),
        );

        $topScore = $matches[0]->score ?? null;
        $minimum = (float) config('chat.min_similarity');
        $relevant = array_values(array_filter($matches, fn ($match): bool => $match->score >= $minimum));

        if ($relevant === []) {
            return ['passages' => [], 'top_score' => $topScore];
        }

        $chunks = DocumentChunk::query()
            ->with('document:id,title')
            ->whereIn('id', array_map(fn ($match): int => $match->chunkId, $relevant))
            ->get()
            ->keyBy('id');

        $passages = [];

        foreach ($relevant as $match) {
            $chunk = $chunks->get($match->chunkId);

            if ($chunk !== null) {
                $passages[] = new RetrievedPassage(count($passages) + 1, $chunk, $chunk->document->title, $match->score);
            }
        }

        return ['passages' => $passages, 'top_score' => $topScore];
    }
}
