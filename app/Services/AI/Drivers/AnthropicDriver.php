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
use App\Services\AI\Exceptions\AiUnavailableException;
use App\Services\AI\Support\ProviderHttp;
use App\Services\AI\Support\ServerSentEvents;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * Claude via the Anthropic Messages API (raw HTTP through Laravel's client).
 */
class AnthropicDriver implements AiClient
{
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * @param  array{api_key?: string|null, base_url: string, api_version: string, effort?: string|null, refusal_fallback?: bool}  $config
     */
    public function __construct(
        private array $config,
        private ?string $chatModel,
        private int $defaultMaxOutputTokens,
        private ProviderHttp $http,
    ) {}

    public function provider(): string
    {
        return 'anthropic';
    }

    public function model(): string
    {
        return $this->chatModel ?? throw new AiConfigurationException('AI_MODEL is not set.');
    }

    public function chat(ChatRequest $request): ChatResponse
    {
        $response = $this->http->send(fn (): Response => $this->client()->post('/v1/messages', $this->payload($request)));

        return $this->toChatResponse($response->json());
    }

    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse
    {
        $response = $this->http->send(
            fn (): Response => $this->client(streaming: true)->post('/v1/messages', [...$this->payload($request), 'stream' => true]),
        );

        $text = '';
        $model = $this->model();
        $inputTokens = 0;
        $outputTokens = 0;
        $stopReason = null;

        foreach (ServerSentEvents::from($response->toPsrResponse()->getBody()) as $event) {
            $payload = json_decode($event['data'], true);

            if (! is_array($payload)) {
                continue;
            }

            switch ($payload['type'] ?? null) {
                case 'message_start':
                    $model = $payload['message']['model'] ?? $model;
                    $inputTokens = $this->inputTokens($payload['message']['usage'] ?? []);
                    break;
                case 'content_block_delta':
                    if (($payload['delta']['type'] ?? null) === 'text_delta') {
                        $delta = (string) $payload['delta']['text'];
                        $text .= $delta;
                        $onDelta($delta);
                    }
                    break;
                case 'message_delta':
                    $stopReason = $payload['delta']['stop_reason'] ?? $stopReason;
                    $outputTokens = (int) ($payload['usage']['output_tokens'] ?? $outputTokens);
                    break;
                case 'error':
                    $type = $payload['error']['type'] ?? 'error';
                    $message = 'Anthropic stream error ('.$type.'): '.($payload['error']['message'] ?? 'unknown');

                    throw $type === 'overloaded_error'
                        ? new AiUnavailableException($message)
                        : new AiResponseException($message);
            }
        }

        $this->guardAgainstRefusal($stopReason);

        return new ChatResponse($text, new TokenUsage($inputTokens, $outputTokens), $model, $stopReason);
    }

    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse
    {
        $payload = $this->payload($request);
        $payload['output_config']['format'] = ['type' => 'json_schema', 'schema' => $schema->schema];

        $response = $this->http->send(fn (): Response => $this->client()->post('/v1/messages', $payload));
        $chat = $this->toChatResponse($response->json());

        $data = json_decode($chat->text, true);

        if (! is_array($data)) {
            throw new AiResponseException("Anthropic returned invalid JSON for schema {$schema->name}.");
        }

        return new StructuredResponse($data, $chat->usage, $chat->model);
    }

    public function embed(array $inputs): EmbeddingResponse
    {
        throw new AiConfigurationException('Anthropic does not offer an embeddings API. Set AI_EMBEDDING_PROVIDER=openai.');
    }

    private function client(bool $streaming = false): PendingRequest
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            throw new AiConfigurationException('ANTHROPIC_API_KEY is not set.');
        }

        $headers = [
            'x-api-key' => $apiKey,
            'anthropic-version' => $this->config['api_version'],
        ];

        if ($this->config['refusal_fallback'] ?? false) {
            $headers['anthropic-beta'] = self::FALLBACK_BETA;
        }

        return $this->http->request($streaming)
            ->baseUrl(rtrim($this->config['base_url'], '/'))
            ->withHeaders($headers);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ChatRequest $request): array
    {
        $payload = [
            'model' => $this->model(),
            'max_tokens' => $request->maxOutputTokens ?? $this->defaultMaxOutputTokens,
            'system' => $request->system,
            'messages' => array_map(fn (ChatMessage $message): array => [
                'role' => $message->role->value,
                'content' => $message->content,
            ], $request->messages),
        ];

        if (! empty($this->config['effort'])) {
            $payload['output_config'] = ['effort' => $this->config['effort']];
        }

        if ($this->config['refusal_fallback'] ?? false) {
            $payload['fallbacks'] = 'default';
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function toChatResponse(?array $body): ChatResponse
    {
        if (! is_array($body) || ! is_array($body['content'] ?? null)) {
            throw new AiResponseException('Anthropic returned an unexpected response body.');
        }

        $stopReason = $body['stop_reason'] ?? null;
        $this->guardAgainstRefusal($stopReason);

        $text = collect($body['content'])
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        return new ChatResponse(
            text: $text,
            usage: new TokenUsage(
                $this->inputTokens($body['usage'] ?? []),
                (int) ($body['usage']['output_tokens'] ?? 0),
            ),
            model: $body['model'] ?? $this->model(),
            stopReason: $stopReason,
        );
    }

    /**
     * Cached prompt tokens are reported separately; count them all as input.
     *
     * @param  array<string, mixed>  $usage
     */
    private function inputTokens(array $usage): int
    {
        return (int) ($usage['input_tokens'] ?? 0)
            + (int) ($usage['cache_creation_input_tokens'] ?? 0)
            + (int) ($usage['cache_read_input_tokens'] ?? 0);
    }

    private function guardAgainstRefusal(?string $stopReason): void
    {
        if ($stopReason === 'refusal') {
            throw new AiRefusedException('Anthropic declined the request (stop_reason=refusal).');
        }
    }
}
