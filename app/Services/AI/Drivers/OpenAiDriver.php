<?php

namespace App\Services\AI\Drivers;

use App\Services\AI\AiClient;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\ChatResponse;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Data\StructuredResponse;
use App\Services\AI\Data\TokenUsage;
use App\Services\AI\Exceptions\AiConfigurationException;
use App\Services\AI\Exceptions\AiRefusedException;
use App\Services\AI\Exceptions\AiResponseException;
use App\Services\AI\Support\ProviderHttp;
use App\Services\AI\Support\ServerSentEvents;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * OpenAI Chat Completions and Embeddings APIs (raw HTTP through Laravel's client).
 */
class OpenAiDriver implements AiClient
{
    /**
     * @param  array{api_key?: string|null, base_url: string}  $config
     */
    public function __construct(
        private array $config,
        private ?string $chatModel,
        private ?string $embeddingModel,
        private int $defaultMaxOutputTokens,
        private ProviderHttp $http,
    ) {}

    public function provider(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return $this->chatModel
            ?? $this->embeddingModel
            ?? throw new AiConfigurationException('AI_MODEL is not set.');
    }

    public function chat(ChatRequest $request): ChatResponse
    {
        $response = $this->http->send(fn (): Response => $this->client()->post('/chat/completions', $this->payload($request)));

        return $this->toChatResponse($response->json());
    }

    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse
    {
        $response = $this->http->send(fn (): Response => $this->client(streaming: true)->post('/chat/completions', [
            ...$this->payload($request),
            'stream' => true,
            'stream_options' => ['include_usage' => true],
        ]));

        $text = '';
        $model = $this->chatModel();
        $usage = new TokenUsage;
        $finishReason = null;

        foreach (ServerSentEvents::from($response->toPsrResponse()->getBody()) as $event) {
            if ($event['data'] === '[DONE]') {
                break;
            }

            $chunk = json_decode($event['data'], true);

            if (! is_array($chunk)) {
                continue;
            }

            if (isset($chunk['error'])) {
                throw new AiResponseException('OpenAI stream error: '.($chunk['error']['message'] ?? 'unknown'));
            }

            $model = $chunk['model'] ?? $model;
            $choice = $chunk['choices'][0] ?? null;

            if (is_array($choice)) {
                if (! empty($choice['delta']['refusal'])) {
                    throw new AiRefusedException('OpenAI declined the request.');
                }

                $delta = $choice['delta']['content'] ?? null;

                if (is_string($delta) && $delta !== '') {
                    $text .= $delta;
                    $onDelta($delta);
                }

                $finishReason = $choice['finish_reason'] ?? $finishReason;
            }

            if (is_array($chunk['usage'] ?? null)) {
                $usage = $this->usage($chunk['usage']);
            }
        }

        return new ChatResponse($text, $usage, $model, $finishReason);
    }

    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse
    {
        $response = $this->http->send(fn (): Response => $this->client()->post('/chat/completions', [
            ...$this->payload($request),
            'response_format' => [
                'type' => 'json_schema',
                'json_schema' => ['name' => $schema->name, 'schema' => $schema->schema, 'strict' => true],
            ],
        ]));

        $chat = $this->toChatResponse($response->json());
        $data = json_decode($chat->text, true);

        if (! is_array($data)) {
            throw new AiResponseException("OpenAI returned invalid JSON for schema {$schema->name}.");
        }

        return new StructuredResponse($data, $chat->usage, $chat->model);
    }

    public function embed(array $inputs): EmbeddingResponse
    {
        $model = $this->embeddingModel ?? throw new AiConfigurationException('AI_EMBEDDING_MODEL is not set.');

        $response = $this->http->send(fn (): Response => $this->client()->post('/embeddings', [
            'model' => $model,
            'input' => $inputs,
        ]));

        $data = $response->json('data');

        if (! is_array($data) || count($data) !== count($inputs)) {
            throw new AiResponseException('OpenAI returned an unexpected embeddings response.');
        }

        usort($data, fn (array $a, array $b): int => $a['index'] <=> $b['index']);

        $vectors = array_map(
            fn (array $item): array => array_values(array_map(floatval(...), $item['embedding'])),
            $data,
        );

        return new EmbeddingResponse(
            vectors: $vectors,
            usage: new TokenUsage((int) $response->json('usage.prompt_tokens', 0)),
            model: $response->json('model') ?? $model,
        );
    }

    private function chatModel(): string
    {
        return $this->chatModel ?? throw new AiConfigurationException('AI_MODEL is not set.');
    }

    private function client(bool $streaming = false): PendingRequest
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            throw new AiConfigurationException('OPENAI_API_KEY is not set.');
        }

        return $this->http->request($streaming)
            ->baseUrl(rtrim($this->config['base_url'], '/'))
            ->withToken($apiKey);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ChatRequest $request): array
    {
        return [
            'model' => $this->chatModel(),
            'max_completion_tokens' => $request->maxOutputTokens ?? $this->defaultMaxOutputTokens,
            'messages' => [
                ['role' => 'system', 'content' => $request->system],
                ...array_map(fn (ChatMessage $message): array => [
                    'role' => $message->role->value,
                    'content' => $message->content,
                ], $request->messages),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function toChatResponse(?array $body): ChatResponse
    {
        $message = $body['choices'][0]['message'] ?? null;

        if (! is_array($message)) {
            throw new AiResponseException('OpenAI returned an unexpected response body.');
        }

        if (! empty($message['refusal'])) {
            throw new AiRefusedException('OpenAI declined the request.');
        }

        return new ChatResponse(
            text: (string) ($message['content'] ?? ''),
            usage: $this->usage($body['usage'] ?? []),
            model: $body['model'] ?? $this->chatModel(),
            stopReason: $body['choices'][0]['finish_reason'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    private function usage(array $usage): TokenUsage
    {
        return new TokenUsage(
            (int) ($usage['prompt_tokens'] ?? 0),
            (int) ($usage['completion_tokens'] ?? 0),
        );
    }
}
