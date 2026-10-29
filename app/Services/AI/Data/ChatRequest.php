<?php

namespace App\Services\AI\Data;

use App\Enums\AiFeature;

final readonly class ChatRequest
{
    /**
     * @param  list<ChatMessage>  $messages  Oldest first; the last message must come from the user.
     */
    public function __construct(
        public AiFeature $feature,
        public string $system,
        public array $messages,
        public ?int $maxOutputTokens = null,
    ) {}
}
