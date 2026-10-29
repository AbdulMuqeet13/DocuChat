<?php

namespace App\Services\AI\Exceptions;

use App\Enums\AiCallStatus;
use RuntimeException;
use Throwable;

/**
 * Base class for AI failures. getMessage() is for logs; userMessage() is safe to show in the UI.
 */
class AiException extends RuntimeException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function userMessage(): string
    {
        return 'The assistant could not answer right now. Please try again in a moment.';
    }

    public function status(): AiCallStatus
    {
        return AiCallStatus::Failed;
    }

    /**
     * Whether trying the same request again later may succeed.
     */
    public function isTransient(): bool
    {
        return false;
    }
}
