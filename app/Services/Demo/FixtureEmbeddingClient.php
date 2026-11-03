<?php

namespace App\Services\Demo;

use App\Services\AI\AiClient;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\ChatResponse;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Data\StructuredResponse;
use App\Services\AI\Data\TokenUsage;
use App\Services\AI\Exceptions\AiConfigurationException;
use Closure;
use LogicException;

/**
 * Embeddings client that answers from the fixture first and only sends the
 * missing texts to the real (metered) provider, recording them for next time.
 */
class FixtureEmbeddingClient implements AiClient
{
    public function __construct(
        private AiClient $provider,
        private EmbeddingFixture $fixture,
    ) {}

    public function embed(array $inputs): EmbeddingResponse
    {
        $model = $this->model();
        $vectors = [];
        $missing = [];

        foreach ($inputs as $index => $input) {
            $cached = $this->fixture->get($model, $input);

            if ($cached === null) {
                $missing[$index] = $input;
            } else {
                $vectors[$index] = $cached;
            }
        }

        $usage = new TokenUsage;

        if ($missing !== []) {
            $response = $this->provider->embed(array_values($missing));
            $usage = $response->usage;

            foreach (array_keys($missing) as $position => $index) {
                $vectors[$index] = $response->vectors[$position];
                $this->fixture->put($model, $missing[$index], $response->vectors[$position]);
            }
        }

        ksort($vectors);

        return new EmbeddingResponse(array_values($vectors), $usage, $model);
    }

    public function provider(): string
    {
        return $this->provider->provider();
    }

    /**
     * Chunks are stored under the configured model name, the same name retrieval queries use.
     */
    public function model(): string
    {
        $model = config('ai.embedding_model');

        if (! is_string($model) || $model === '') {
            throw new AiConfigurationException('AI_EMBEDDING_MODEL is not set.');
        }

        return $model;
    }

    public function chat(ChatRequest $request): ChatResponse
    {
        throw new LogicException('The fixture client only embeds.');
    }

    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse
    {
        throw new LogicException('The fixture client only embeds.');
    }

    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse
    {
        throw new LogicException('The fixture client only embeds.');
    }
}
