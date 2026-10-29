<?php

use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Services\AI\AiManager;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Exceptions\AiConfigurationException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();

    config([
        'ai.provider' => 'openai',
        'ai.model' => 'gpt-test',
        'ai.embedding_provider' => 'openai',
        'ai.embedding_model' => 'text-embedding-3-small',
        'ai.providers.openai.api_key' => 'sk-test',
        'ai.pricing.gpt-test' => ['input' => 1.0, 'output' => 2.0],
    ]);
});

function openAiRequest(): ChatRequest
{
    return new ChatRequest(AiFeature::Chat, 'Be helpful.', [ChatMessage::user('Hi'), ChatMessage::assistant('Hello!'), ChatMessage::user('Opening hours?')]);
}

it('sends a chat completion with the system prompt first', function () {
    Http::fake(['api.openai.com/*' => Http::response([
        'model' => 'gpt-test',
        'choices' => [['message' => ['role' => 'assistant', 'content' => 'We open at 9.'], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 5],
    ])]);

    $response = app(AiManager::class)->chat()->chat(openAiRequest());

    expect($response->text)->toBe('We open at 9.');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions'
        && $request->header('Authorization') === ['Bearer sk-test']
        && $request['model'] === 'gpt-test'
        && $request['messages'] === [
            ['role' => 'system', 'content' => 'Be helpful.'],
            ['role' => 'user', 'content' => 'Hi'],
            ['role' => 'assistant', 'content' => 'Hello!'],
            ['role' => 'user', 'content' => 'Opening hours?'],
        ]);
    expect((float) AiUsageLog::sole()->estimated_cost_usd)->toBe(0.00006);
});

it('streams content deltas and reads usage from the final chunk', function () {
    $body = implode("\n\n", [
        'data: {"model":"gpt-test","choices":[{"delta":{"role":"assistant","content":""}}]}',
        'data: {"model":"gpt-test","choices":[{"delta":{"content":"We open "}}]}',
        'data: {"model":"gpt-test","choices":[{"delta":{"content":"at 9."},"finish_reason":"stop"}]}',
        'data: {"model":"gpt-test","choices":[],"usage":{"prompt_tokens":60,"completion_tokens":4}}',
        'data: [DONE]',
    ])."\n\n";
    Http::fake(['api.openai.com/*' => Http::response($body, 200, ['Content-Type' => 'text/event-stream'])]);

    $deltas = [];
    $response = app(AiManager::class)->chat()->streamChat(openAiRequest(), function (string $delta) use (&$deltas) {
        $deltas[] = $delta;
    });

    expect($deltas)->toBe(['We open ', 'at 9.'])
        ->and($response->usage->inputTokens)->toBe(60)
        ->and($response->usage->outputTokens)->toBe(4);
    Http::assertSent(fn (Request $request) => $request['stream'] === true
        && $request['stream_options'] === ['include_usage' => true]);
});

it('uses a strict json_schema response format for structured output', function () {
    Http::fake(['api.openai.com/*' => Http::response([
        'choices' => [['message' => ['content' => '{"topic":"Hours"}'], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 3],
    ])]);
    $schema = new JsonSchema('topic', ['type' => 'object', 'properties' => ['topic' => ['type' => 'string']], 'required' => ['topic'], 'additionalProperties' => false]);

    $response = app(AiManager::class)->chat()->structured(openAiRequest(), $schema);

    expect($response->data)->toBe(['topic' => 'Hours']);
    Http::assertSent(fn (Request $request) => $request['response_format'] === [
        'type' => 'json_schema',
        'json_schema' => ['name' => 'topic', 'schema' => $schema->schema, 'strict' => true],
    ]);
});

it('returns embeddings in input order even when the API reorders them', function () {
    Http::fake(['api.openai.com/*' => Http::response([
        'model' => 'text-embedding-3-small',
        'data' => [
            ['index' => 1, 'embedding' => [0.0, 1.0]],
            ['index' => 0, 'embedding' => [1.0, 0.0]],
        ],
        'usage' => ['prompt_tokens' => 8],
    ])]);

    $response = app(AiManager::class)->embeddings()->embed(['first', 'second']);

    expect($response->vectors)->toBe([[1.0, 0.0], [0.0, 1.0]]);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/embeddings'
        && $request['model'] === 'text-embedding-3-small'
        && $request['input'] === ['first', 'second']);
    expect(AiUsageLog::sole())
        ->feature->toBe(AiFeature::Embedding)
        ->input_tokens->toBe(8);
});

it('requires an embedding model', function () {
    config(['ai.embedding_model' => null]);
    Http::fake();

    expect(fn () => app(AiManager::class)->embeddings()->embed(['text']))
        ->toThrow(AiConfigurationException::class, 'AI_EMBEDDING_MODEL is not set.');
});
