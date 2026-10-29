<?php

namespace App\Services\AI\Exceptions;

use App\Enums\AiCallStatus;

class AiRateLimitedException extends AiException
{
    public function userMessage(): string
    {
        return 'The assistant is very busy right now. Please try again in a minute.';
    }

    public function status(): AiCallStatus
    {
        return AiCallStatus::RateLimited;
    }

    public function isTransient(): bool
    {
        return true;
    }
}
