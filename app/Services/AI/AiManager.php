<?php

namespace App\Services\AI;

use App\Services\AI\Drivers\AnthropicDriver;
use App\Services\AI\Drivers\OpenAiDriver;
use App\Services\AI\Exceptions\AiConfigurationException;
use App\Services\AI\Support\ProviderHttp;
use App\Services\AI\Testing\FakeAiClient;
use Illuminate\Contracts\Config\Repository;

/**
 * Builds the configured chat and embedding clients, each wrapped in metering.
 */
class AiManager
{
    private ?AiClient $chatClient = null;

    private ?AiClient $embeddingClient = null;

    private ?FakeAiClient $fake = null;

    public function __construct(
        private Repository $config,
        private CostEstimator $costs,
        private SpendGuard $spendGuard,
    ) {}

    /**
     * Client for chat answers and structured output (AI_PROVIDER / AI_MODEL).
     */
    public function chat(): AiClient
    {
        return $this->chatClient ??= $this->metered(
            $this->fake ?? $this->driver($this->config->string('ai.provider'), chatModel: $this->config->get('ai.model')),
        );
    }

    /**
     * Client for embeddings (AI_EMBEDDING_PROVIDER / AI_EMBEDDING_MODEL).
     */
    public function embeddings(): AiClient
    {
        return $this->embeddingClient ??= $this->metered(
            $this->fake ?? $this->driver(
                $this->config->string('ai.embedding_provider'),
                embeddingModel: $this->config->get('ai.embedding_model'),
            ),
        );
    }

    /**
     * Replace both providers with an in-memory fake. Metering stays active,
     * so usage logging and the spend cap are exercised in tests too.
     */
    public function fake(?FakeAiClient $fake = null): FakeAiClient
    {
        $this->fake = $fake ?? new FakeAiClient;
        $this->chatClient = null;
        $this->embeddingClient = null;

        return $this->fake;
    }

    private function metered(AiClient $driver): AiClient
    {
        return new MeteredAiClient($driver, $this->costs, $this->spendGuard);
    }

    private function driver(string $provider, ?string $chatModel = null, ?string $embeddingModel = null): AiClient
    {
        $providerConfig = $this->config->get("ai.providers.{$provider}");
        $maxOutputTokens = $this->config->integer('ai.max_output_tokens');
        $http = new ProviderHttp(
            providerName: ucfirst($provider),
            timeoutSeconds: $this->config->integer('ai.timeout'),
            retries: $this->config->integer('ai.retries'),
            baseDelayMs: $this->config->integer('ai.retry_base_delay_ms'),
        );

        return match ($provider) {
            'anthropic' => new AnthropicDriver($providerConfig, $chatModel ?: null, $maxOutputTokens, $http),
            'openai' => new OpenAiDriver($providerConfig, $chatModel ?: null, $embeddingModel ?: null, $maxOutputTokens, $http),
            default => throw new AiConfigurationException("Unsupported AI provider [{$provider}]. Use \"anthropic\" or \"openai\"."),
        };
    }
}
