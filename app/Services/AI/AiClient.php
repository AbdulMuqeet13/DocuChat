<?php

namespace App\Services\AI;

use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\ChatResponse;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Data\StructuredResponse;
use App\Services\AI\Exceptions\AiException;
use Closure;

/**
 * Provider-agnostic AI operations. Resolve implementations through AiManager,
 * which adds usage logging, cost estimation and the demo spend cap.
 */
interface AiClient
{
    /**
     * @throws AiException
     */
    public function chat(ChatRequest $request): ChatResponse;

    /**
     * Stream the answer, calling $onDelta with each new piece of text as it arrives.
     *
     * @param  Closure(string): void  $onDelta
     *
     * @throws AiException
     */
    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse;

    /**
     * Ask for a JSON answer that follows the given schema.
     *
     * @throws AiException
     */
    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse;

    /**
     * @param  list<string>  $inputs
     *
     * @throws AiException
     */
    public function embed(array $inputs): EmbeddingResponse;

    /**
     * Provider identifier written to the usage log, e.g. "anthropic".
     */
    public function provider(): string;

    /**
     * The model used for chat, or for embeddings when this client only embeds.
     */
    public function model(): string;
}
