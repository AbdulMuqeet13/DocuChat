<?php

namespace App\Services\AI\Data;

final readonly class StructuredResponse
{
    /**
     * @param  array<string, mixed>  $data  Decoded JSON matching the requested schema.
     */
    public function __construct(
        public array $data,
        public TokenUsage $usage,
        public string $model,
    ) {}
}
