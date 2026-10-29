<?php

namespace App\Services\AI\Exceptions;

/**
 * The model declined to answer for safety reasons.
 */
class AiRefusedException extends AiResponseException
{
    public function userMessage(): string
    {
        return 'The assistant can’t help with that request. Try rephrasing your question.';
    }
}
