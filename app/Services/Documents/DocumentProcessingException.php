<?php

namespace App\Services\Documents;

use RuntimeException;
use Throwable;

/**
 * A permanent problem with the document itself (unreadable, empty, blocked URL).
 * Retrying the job will not help, so it fails straight away with a user-facing message.
 */
class DocumentProcessingException extends RuntimeException
{
    public function __construct(private string $userMessage, ?string $logMessage = null, ?Throwable $previous = null)
    {
        parent::__construct($logMessage ?? $userMessage, 0, $previous);
    }

    public function userMessage(): string
    {
        return $this->userMessage;
    }
}
