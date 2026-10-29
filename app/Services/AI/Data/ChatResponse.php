<?php

namespace App\Services\AI\Data;

final readonly class ChatResponse
{
    public function __construct(
        public string $text,
        public TokenUsage $usage,
        public string $model,
        public ?string $stopReason = null,
    ) {}

    public function wasTruncated(): bool
    {
        return in_array($this->stopReason, ['max_tokens', 'length'], true);
    }
}
