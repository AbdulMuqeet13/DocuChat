<?php

namespace App\Services\AI\Exceptions;

/**
 * The provider rejected the request or returned something we could not use
 * (bad request, refusal, invalid JSON for a structured response).
 */
class AiResponseException extends AiException {}
