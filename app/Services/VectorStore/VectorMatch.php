<?php

namespace App\Services\VectorStore;

final readonly class VectorMatch
{
    /**
     * @param  float  $score  Cosine similarity between -1 and 1.
     */
    public function __construct(
        public int $chunkId,
        public float $score,
    ) {}
}
