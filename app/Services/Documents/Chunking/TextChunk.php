<?php

namespace App\Services\Documents\Chunking;

final readonly class TextChunk
{
    public function __construct(
        public string $content,
        public ?int $pageNumber,
        public int $tokenCount,
    ) {}
}
