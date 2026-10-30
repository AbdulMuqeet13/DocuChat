<?php

namespace App\Services\Chat;

use App\Models\DocumentChunk;

final readonly class RetrievedPassage
{
    /**
     * @param  int  $marker  1-based number the model uses to cite this passage, e.g. [2].
     */
    public function __construct(
        public int $marker,
        public DocumentChunk $chunk,
        public string $documentTitle,
        public float $score,
    ) {}
}
