<?php

namespace App\Services\AI\Data;

final readonly class ChatMessage
{
    public function __construct(
        public ChatRole $role,
        public string $content,
    ) {}

    public static function user(string $content): self
    {
        return new self(ChatRole::User, $content);
    }

    public static function assistant(string $content): self
    {
        return new self(ChatRole::Assistant, $content);
    }
}
