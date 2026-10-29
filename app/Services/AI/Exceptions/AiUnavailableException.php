<?php

namespace App\Services\AI\Exceptions;

use App\Enums\AiCallStatus;

/**
 * Timeouts, network failures and provider outages.
 */
class AiUnavailableException extends AiException
{
    public function __construct(string $message, private bool $timedOut = false, ?\Throwable $previous = null)
    {
        parent::__construct($message, $previous);
    }

    public function userMessage(): string
    {
        return $this->timedOut
            ? 'The assistant took too long to respond. Please try again.'
            : 'The AI service is temporarily unavailable. Please try again shortly.';
    }

    public function status(): AiCallStatus
    {
        return $this->timedOut ? AiCallStatus::Timeout : AiCallStatus::Failed;
    }

    public function isTransient(): bool
    {
        return true;
    }
}
