<?php

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Services\AI\AiManager;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Exceptions\AiConfigurationException;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiRefusedException;
use App\Services\AI\Exceptions\AiUnavailableException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();

    config([
        'ai.provider' => 'anthropic',
        'ai.model' => 'claude-opus-5-5',
        'ai.retries' => 2,
        'ai.providers.anthropic.api_key' => 'test-key',
        'ai.providers.anthropic.effort' => 'low',
        'ai.providers.anthropic.refusal_fallback' => true,
    ]);
});

function anthropicMessage(string $text, string $stopReason = 'end_turn'): array
{
    return [
        'id' => 'msg_1',
        'type' => 'message',
        'model' => 'claude-opus-5-5',
        'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => $text]],
        'stop_reason' => $stopReason,
        'usage' => ['input_tokens' => 1000, 'output_tokens' => 200],
    ];
}

function questionRequest(): ChatRequest
{
    return new ChatRequest(AiFeature::Chat, 'Answer only from the context.', [ChatMessage::user('What are your fees?')]);
}

it('sends a Messages API request and returns the text answer', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(anthropicMessage('Fees start at $150 per hour.'))]);

    $response = app(AiManager::class)->chat()->chat(questionRequest());

    expect($response->text)->toBe('Fees start at $150 per hour.')
        ->and($response->usage->inputTokens)->toBe(1000)
        ->and($response->usage->outputTokens)->toBe(200);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.anthropic.com/v1/messages'
        && $request->header('x-api-key') === ['test-key']
        && $request->header('anthropic-version') === ['2026-10-21']
        && $request->header('anthropic-beta') === ['server-side-fallback-2026-07-01']
        && $request['model'] === 'claude-opus-5-5'
        && $request['system'] === 'Answer only from the context.'
        && $request['messages'] === [['role' => 'user', 'content' => 'What are your fees?']]
        && $request['output_config'] === ['effort' => 'low']
        && $request['fallbacks'] === 'default'
        && ! isset($request['temperature']));
});

it('logs the call with tokens and estimated cost', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(anthropicMessage('Hello'))]);

    app(AiManager::class)->chat()->chat(questionRequest());

    $log = AiUsageLog::sole();
    expect($log)
        ->feature->toBe(AiFeature::Chat)
        ->provider->toBe('anthropic')
        ->model->toBe('claude-opus-5-5')
        ->input_tokens->toBe(1000)
        ->output_tokens->toBe(200)
        ->status->toBe(AiCallStatus::Success)
        // 1000 * $4/M + 200 * $20/M
        ->and((float) $log->estimated_cost_usd)->toBe(0.008);
});

it('omits the fallback beta when refusal fallback is disabled', function () {
    config(['ai.providers.anthropic.refusal_fallback' => false]);
    Http::fake(['api.anthropic.com/*' => Http::response(anthropicMessage('Hello'))]);

    app(AiManager::class)->chat()->chat(questionRequest());

    Http::assertSent(fn (Request $request) => ! $request->hasHeader('anthropic-beta') && ! isset($request['fallbacks']));
});

it('streams text deltas and reads usage from the stream events', function () {
    $events = implode("\n\n", [
        'event: message_start'."\n".'data: {"type":"message_start","message":{"model":"claude-opus-5-5","usage":{"input_tokens":900,"output_tokens":1}}}',
        'event: content_block_start'."\n".'data: {"type":"content_block_start","index":0,"content_block":{"type":"text","text":""}}',
        'event: content_block_delta'."\n".'data: {"type":"content_block_delta","index":0,"delta":{"type":"text_delta","text":"Our office "}}',
        'event: ping'."\n".'data: {"type":"ping"}',
        'event: content_block_delta'."\n".'data: {"type":"content_block_delta","index":0,"delta":{"type":"text_delta","text":"opens at 9am."}}',
        'event: message_delta'."\n".'data: {"type":"message_delta","delta":{"stop_reason":"end_turn"},"usage":{"output_tokens":42}}',
        'event: message_stop'."\n".'data: {"type":"message_stop"}',
    ])."\n\n";
    Http::fake(['api.anthropic.com/*' => Http::response($events, 200, ['Content-Type' => 'text/event-stream'])]);

    $deltas = [];
    $response = app(AiManager::class)->chat()->streamChat(questionRequest(), function (string $delta) use (&$deltas) {
        $deltas[] = $delta;
    });

    expect($deltas)->toBe(['Our office ', 'opens at 9am.'])
        ->and($response->text)->toBe('Our office opens at 9am.')
        ->and($response->usage->inputTokens)->toBe(900)
        ->and($response->usage->outputTokens)->toBe(42);
    Http::assertSent(fn (Request $request) => $request['stream'] === true);
    expect(AiUsageLog::sole()->output_tokens)->toBe(42);
});

it('requests JSON that follows a schema and decodes it', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(anthropicMessage('{"topic":"Billing"}'))]);
    $schema = new JsonSchema('topic', [
        'type' => 'object',
        'properties' => ['topic' => ['type' => 'string']],
        'required' => ['topic'],
        'additionalProperties' => false,
    ]);

    $response = app(AiManager::class)->chat()->structured(questionRequest(), $schema);

    expect($response->data)->toBe(['topic' => 'Billing']);
    Http::assertSent(fn (Request $request) => $request['output_config'] === [
        'effort' => 'low',
        'format' => ['type' => 'json_schema', 'schema' => $schema->schema],
    ]);
});

it('retries rate limited requests with backoff and then succeeds', function () {
    Http::fakeSequence('api.anthropic.com/*')
        ->push(['error' => ['type' => 'rate_limit_error', 'message' => 'Slow down']], 429, ['retry-after' => '2'])
        ->push(['error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']], 529)
        ->push(anthropicMessage('Finally'));

    $response = app(AiManager::class)->chat()->chat(questionRequest());

    expect($response->text)->toBe('Finally');
    Http::assertSentCount(3);
    Sleep::assertSlept(fn ($duration) => $duration->totalMilliseconds === 2000.0, 1);
    expect(AiUsageLog::sole()->status)->toBe(AiCallStatus::Success);
});

it('throws a rate limit error with a friendly message once retries run out', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'Slow down']], 429)]);

    expect(fn () => app(AiManager::class)->chat()->chat(questionRequest()))
        ->toThrow(fn (AiRateLimitedException $exception) => expect($exception->userMessage())
            ->toBe('The assistant is very busy right now. Please try again in a minute.'));

    Http::assertSentCount(3);
    expect(AiUsageLog::sole())
        ->status->toBe(AiCallStatus::RateLimited)
        ->error_message->toContain('HTTP 429');
});

it('does not retry rejected credentials', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

    expect(fn () => app(AiManager::class)->chat()->chat(questionRequest()))
        ->toThrow(AiConfigurationException::class);

    Http::assertSentCount(1);
});

it('reports server errors as a temporary outage', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'boom']], 500)]);

    expect(fn () => app(AiManager::class)->chat()->chat(questionRequest()))
        ->toThrow(fn (AiUnavailableException $exception) => expect($exception->isTransient())->toBeTrue());
});

it('raises a refusal error when the model declines', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(anthropicMessage('', 'refusal'))]);

    expect(fn () => app(AiManager::class)->chat()->chat(questionRequest()))
        ->toThrow(AiRefusedException::class);
});

it('fails clearly without an API key and sends nothing', function () {
    config(['ai.providers.anthropic.api_key' => null]);
    Http::fake();

    expect(fn () => app(AiManager::class)->chat()->chat(questionRequest()))
        ->toThrow(AiConfigurationException::class, 'ANTHROPIC_API_KEY is not set.');

    Http::assertNothingSent();
});

it('explains that Anthropic cannot embed', function () {
    config(['ai.embedding_provider' => 'anthropic']);

    expect(fn () => app(AiManager::class)->embeddings()->embed(['hello']))
        ->toThrow(AiConfigurationException::class, 'Anthropic does not offer an embeddings API. Set AI_EMBEDDING_PROVIDER=openai.');
});
