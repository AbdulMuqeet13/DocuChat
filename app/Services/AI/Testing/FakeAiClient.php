<?php

namespace App\Services\AI\Testing;

use App\Services\AI\AiClient;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\ChatResponse;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Data\StructuredResponse;
use App\Services\AI\Data\TokenUsage;
use App\Services\AI\Exceptions\AiException;
use Closure;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;

/**
 * In-memory AI client for tests. Answers are queued; embeddings are a
 * deterministic bag-of-words hash, so texts that share words are similar.
 */
class FakeAiClient implements AiClient
{
    public const int EMBEDDING_DIMENSIONS = 64;

    /** @var list<string|AiException> */
    private array $chatResponses = [];

    /** @var list<array<string, mixed>|AiException> */
    private array $structuredResponses = [];

    private ?AiException $embeddingFailure = null;

    /** @var list<ChatRequest> */
    private array $chatRequests = [];

    /** @var list<array{request: ChatRequest, schema: JsonSchema}> */
    private array $structuredRequests = [];

    /** @var list<list<string>> */
    private array $embeddingBatches = [];

    public function respondWith(string|AiException ...$responses): static
    {
        array_push($this->chatResponses, ...$responses);

        return $this;
    }

    /**
     * @param  array<string, mixed>|AiException  ...$responses
     */
    public function respondWithStructured(array|AiException ...$responses): static
    {
        array_push($this->structuredResponses, ...$responses);

        return $this;
    }

    public function failEmbeddingsWith(AiException $exception): static
    {
        $this->embeddingFailure = $exception;

        return $this;
    }

    public function provider(): string
    {
        return 'fake';
    }

    public function model(): string
    {
        return 'fake-model';
    }

    public function chat(ChatRequest $request): ChatResponse
    {
        $this->chatRequests[] = $request;

        $text = $this->nextChatResponse();

        return new ChatResponse($text, $this->usageFor($request, $text), $this->model(), 'end_turn');
    }

    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse
    {
        $this->chatRequests[] = $request;

        $text = $this->nextChatResponse();

        foreach (preg_split('/(?<=\s)/', $text) ?: [] as $piece) {
            if ($piece !== '') {
                $onDelta($piece);
            }
        }

        return new ChatResponse($text, $this->usageFor($request, $text), $this->model(), 'end_turn');
    }

    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse
    {
        $this->structuredRequests[] = ['request' => $request, 'schema' => $schema];

        $next = array_shift($this->structuredResponses) ?? [];

        if ($next instanceof AiException) {
            throw $next;
        }

        return new StructuredResponse($next, $this->usageFor($request, (string) json_encode($next)), $this->model());
    }

    public function embed(array $inputs): EmbeddingResponse
    {
        $this->embeddingBatches[] = $inputs;

        if ($this->embeddingFailure !== null) {
            throw $this->embeddingFailure;
        }

        return new EmbeddingResponse(
            vectors: array_map(static::vectorFor(...), $inputs),
            usage: new TokenUsage(array_sum(array_map(fn (string $input): int => $this->tokensIn($input), $inputs))),
            model: 'fake-embedding-model',
        );
    }

    /**
     * @return list<float>
     */
    public static function vectorFor(string $text): array
    {
        $vector = array_fill(0, self::EMBEDDING_DIMENSIONS, 0.0);

        foreach (Str::of($text)->lower()->matchAll('/[a-z0-9]{3,}/') as $word) {
            $vector[crc32($word) % self::EMBEDDING_DIMENSIONS] += 1.0;
        }

        return array_values($vector);
    }

    /**
     * @return list<ChatRequest>
     */
    public function chatRequests(): array
    {
        return $this->chatRequests;
    }

    /**
     * @return list<array{request: ChatRequest, schema: JsonSchema}>
     */
    public function structuredRequests(): array
    {
        return $this->structuredRequests;
    }

    /**
     * @return list<list<string>>
     */
    public function embeddingBatches(): array
    {
        return $this->embeddingBatches;
    }

    public function assertChatCount(int $expected): void
    {
        Assert::assertCount($expected, $this->chatRequests, 'Unexpected number of chat requests.');
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame([], $this->chatRequests, 'Chat requests were sent.');
        Assert::assertSame([], $this->structuredRequests, 'Structured requests were sent.');
        Assert::assertSame([], $this->embeddingBatches, 'Embedding requests were sent.');
    }

    private function nextChatResponse(): string
    {
        $next = array_shift($this->chatResponses) ?? 'This is a fake answer.';

        if ($next instanceof AiException) {
            throw $next;
        }

        return $next;
    }

    private function usageFor(ChatRequest $request, string $output): TokenUsage
    {
        $input = $request->system.' '.implode(' ', array_map(fn (ChatMessage $message): string => $message->content, $request->messages));

        return new TokenUsage($this->tokensIn($input), $this->tokensIn($output));
    }

    private function tokensIn(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 4);
    }
}
