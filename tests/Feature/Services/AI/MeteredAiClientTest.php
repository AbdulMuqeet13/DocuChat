<?php

use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Exceptions\AiBudgetExceededException;
use App\Services\AI\Exceptions\AiUnavailableException;

function fakeChatRequest(): ChatRequest
{
    return new ChatRequest(AiFeature::WidgetChat, 'System', [ChatMessage::user('Question')]);
}

it('blocks AI calls once the demo daily spend cap is reached', function () {
    config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 1.00]);
    AiUsageLog::factory()->costing(0.60)->create();
    AiUsageLog::factory()->costing(0.40)->create();
    $fake = app(AiManager::class)->fake();

    expect(fn () => app(AiManager::class)->chat()->chat(fakeChatRequest()))
        ->toThrow(fn (AiBudgetExceededException $exception) => expect($exception->userMessage())
            ->toContain('reached its AI usage limit for today'));

    $fake->assertNothingSent();
    expect(AiUsageLog::count())->toBe(2);
});

it('ignores spend from previous days', function () {
    config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 1.00]);
    AiUsageLog::factory()->costing(5.00)->create(['created_at' => now()->subDay()]);
    app(AiManager::class)->fake()->respondWith('Still here');

    expect(app(AiManager::class)->chat()->chat(fakeChatRequest())->text)->toBe('Still here');
});

it('does not cap spend outside demo mode', function () {
    config(['demo.enabled' => false, 'demo.limits.daily_spend_cap_usd' => 1.00]);
    AiUsageLog::factory()->costing(5.00)->create();
    app(AiManager::class)->fake()->respondWith('No cap');

    expect(app(AiManager::class)->chat()->chat(fakeChatRequest())->text)->toBe('No cap');
});

it('attributes usage to the workspace, user and IP in context', function () {
    $workspace = Workspace::factory()->create();
    AiUsageContext::set($workspace->id, $workspace->owner_id, '203.0.113.7');
    app(AiManager::class)->fake();

    app(AiManager::class)->chat()->chat(fakeChatRequest());

    expect(AiUsageLog::sole())
        ->workspace_id->toBe($workspace->id)
        ->user_id->toBe($workspace->owner_id)
        ->ip_address->toBe('203.0.113.7')
        ->feature->toBe(AiFeature::WidgetChat);
});

it('falls back to the signed in user when no context is set', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(AiManager::class)->fake();

    app(AiManager::class)->chat()->chat(fakeChatRequest());

    expect(AiUsageLog::sole()->user_id)->toBe($user->id);
});

it('logs failed calls and rethrows the error', function () {
    app(AiManager::class)->fake()->respondWith(new AiUnavailableException('Timed out', timedOut: true));

    expect(fn () => app(AiManager::class)->chat()->chat(fakeChatRequest()))
        ->toThrow(AiUnavailableException::class);

    expect(AiUsageLog::sole())
        ->status->value->toBe('timeout')
        ->error_message->toBe('Timed out');
});
