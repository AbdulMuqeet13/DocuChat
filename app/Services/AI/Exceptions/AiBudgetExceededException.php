<?php

namespace App\Services\AI\Exceptions;

/**
 * The demo's daily AI spend cap has been reached; no request was sent.
 */
class AiBudgetExceededException extends AiException
{
    public function userMessage(): string
    {
        return 'This demo has reached its AI usage limit for today. AI features will be back tomorrow. Thanks for trying it!';
    }
}
