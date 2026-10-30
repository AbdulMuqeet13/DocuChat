<?php

use App\Enums\AiFeature;
use App\Jobs\LabelTopics;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the insights overview with deferred charts', function () {
    $conversation = Conversation::factory()->fromWidget()->create();
    Message::factory()->for($conversation)->create(['topic' => 'Pricing']);
    Message::factory()->for($conversation)->fromAssistant()->create();
    $workspace = $conversation->workspace;

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.insights.show', [$workspace, 'days' => 7]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('insights/show')
            ->where('days', 7)
            ->where('summary.questions', 1)
            ->missing('questionsPerDay')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('questionsPerDay', 7)
                ->where('topTopics.0.topic', 'Pricing')));
});

it('falls back to 30 days for an unsupported period', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.insights.show', [$workspace, 'days' => 365]))
        ->assertInertia(fn (Assert $page) => $page->where('days', 30));
});

it('filters the conversation log', function () {
    $workspace = Workspace::factory()->create();
    $widget = Conversation::factory()->for($workspace)->fromWidget()->create();
    Message::factory()->for($widget)->unanswered()->create();
    Conversation::factory()->for($workspace)->inConsole()->create();

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.insights.conversations.index', [$workspace, 'channel' => 'widget', 'unanswered' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('insights/conversations/index')
            ->has('conversations.data', 1)
            ->where('conversations.data.0.id', $widget->id)
            ->where('conversations.data.0.unanswered_count', 1));
});

it('shows a read-only transcript and hides other workspaces', function () {
    $conversation = Conversation::factory()->fromWidget()->create();
    Message::factory()->for($conversation)->create(['content' => 'Fees?']);

    $this->actingAs($conversation->workspace->owner)
        ->get(route('workspaces.insights.conversations.show', [$conversation->workspace, $conversation]))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.content', 'Fees?'));

    $this->actingAs(User::factory()->create())
        ->get(route('workspaces.insights.conversations.show', [$conversation->workspace, $conversation]))
        ->assertNotFound();
});

it('queues topic grouping on request', function () {
    Queue::fake();
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)->post(route('workspaces.insights.topics.store', $workspace))->assertRedirect();

    Queue::assertPushed(LabelTopics::class);
});

it('returns 404 for another user\'s insights', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('workspaces.insights.show', Workspace::factory()->create()))
        ->assertNotFound();
});

describe('AI usage', function () {
    it('shows installation-wide spend to administrators', function () {
        config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 2.0]);
        AiUsageLog::factory()->costing(0.25)->create(['feature' => AiFeature::Chat]);
        AiUsageLog::factory()->costing(0.05)->create(['feature' => AiFeature::Embedding, 'status' => 'failed']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.ai-usage'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/ai-usage')
                ->where('summary.spent_today', 0.3)
                ->where('summary.daily_cap', 2)
                ->where('summary.period_calls', 2)
                ->where('summary.failure_rate', 0.5)
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('byFeature.0.label', 'Chat console')
                    ->has('recentCalls', 2)));
    });

    it('is forbidden for regular users', function () {
        $this->actingAs(User::factory()->create())->get(route('admin.ai-usage'))->assertForbidden();
    });
});
