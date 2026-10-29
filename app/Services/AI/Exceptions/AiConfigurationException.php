<?php

namespace App\Services\AI\Exceptions;

/**
 * Missing API keys or models, unsupported providers, or rejected credentials.
 */
class AiConfigurationException extends AiException
{
    public function userMessage(): string
    {
        return 'The assistant is not set up correctly. Please contact support.';
    }
}
