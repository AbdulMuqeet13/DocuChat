<?php

namespace App\Services\AI\Data;

final readonly class EmbeddingResponse
{
    /**
     * @param  list<list<float>>  $vectors  One vector per input, in input order.
     */
    public function __construct(
        public array $vectors,
        public TokenUsage $usage,
        public string $model,
    ) {}
}
