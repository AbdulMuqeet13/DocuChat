<?php

use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\Insights\InsightsPeriod;
use App\Services\Insights\WorkspaceInsights;

function exchange(Conversation $conversation, string $question, array $answerState = [], ?string $topic = null, $at = null): Message
{
    $at ??= now();
    Message::factory()->for($conversation)->create(['content' => $question, 'topic' => $topic, 'created_at' => $at]);

    return Message::factory()->for($conversation)->fromAssistant()->create([...$answerState, 'created_at' => $at]);
}

it('summarizes questions, answer rate, ratings and channel mix for the period', function () {
    $workspace = Workspace::factory()->create();
    $console = Conversation::factory()->for($workspace)->inConsole()->create();
    $widget = Conversation::factory()->for($workspace)->fromWidget()->create();
    exchange($console, 'Fees?', ['feedback' => MessageFeedback::Up]);
    exchange($widget, 'Parking?', ['is_unanswered' => true]);
    exchange($widget, 'Hours?', ['feedback' => MessageFeedback::Down]);
    exchange($widget, 'Old question?', at: now()->subDays(40));

    $summary = app(WorkspaceInsights::class)->summary($workspace, new InsightsPeriod(30));

    expect($summary)->toBe([
        'questions' => 3,
        'answered_rate' => 0.667,
        'unanswered' => 1,
        'conversations' => 2,
        'widget_share' => 0.5,
        'satisfaction' => 0.5,
    ]);
});

it('counts questions per day and fills empty days with zero', function () {
    $workspace = Workspace::factory()->create();
    $conversation = Conversation::factory()->for($workspace)->create();
    exchange($conversation, 'Today?');
    exchange($conversation, 'Also today?');
    exchange($conversation, 'Two days ago?', at: now()->subDays(2));

    $series = app(WorkspaceInsights::class)->questionsPerDay($workspace, new InsightsPeriod(7));

    expect($series)->toHaveCount(7)
        ->and(end($series))->toBe(['date' => now()->toDateString(), 'count' => 2])
        ->and($series[4])->toBe(['date' => now()->subDays(2)->toDateString(), 'count' => 1])
        ->and($series[5]['count'])->toBe(0);
});

it('ranks the most-asked topics', function () {
    $workspace = Workspace::factory()->create();
    $conversation = Conversation::factory()->for($workspace)->create();
    exchange($conversation, 'Price of a will?', topic: 'Pricing');
    exchange($conversation, 'Divorce cost?', topic: 'Pricing');
    exchange($conversation, 'Where are you?', topic: 'Location');
    exchange($conversation, 'Unlabeled?');

    expect(app(WorkspaceInsights::class)->topTopics($workspace, new InsightsPeriod(30)))->toBe([
        ['topic' => 'Pricing', 'count' => 2],
        ['topic' => 'Location', 'count' => 1],
    ]);
});

it('lists unanswered questions with the question text, newest first', function () {
    $workspace = Workspace::factory()->create();
    $conversation = Conversation::factory()->for($workspace)->fromWidget()->create();
    exchange($conversation, 'Do you take dogs?', ['is_unanswered' => true], at: now()->subHour());
    exchange($conversation, 'Do you take cats?', ['is_unanswered' => true]);
    exchange($conversation, 'What are your fees?');

    $items = app(WorkspaceInsights::class)->unansweredQuestions($workspace, new InsightsPeriod(30));

    expect(array_column($items, 'question'))->toBe(['Do you take cats?', 'Do you take dogs?'])
        ->and($items[0]['channel'])->toBe('widget');
});

it('ignores other workspaces', function () {
    $workspace = Workspace::factory()->create();
    exchange(Conversation::factory()->create(), 'Elsewhere?', ['is_unanswered' => true]);

    expect(app(WorkspaceInsights::class)->summary($workspace, new InsightsPeriod(30))['questions'])->toBe(0);
    expect(Message::where('role', MessageRole::User)->count())->toBe(1);
});
