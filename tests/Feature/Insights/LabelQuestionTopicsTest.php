<?php

use App\Actions\Insights\LabelQuestionTopics;
use App\Enums\AiFeature;
use App\Jobs\LabelTopics;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->ai = app(AiManager::class)->fake();
});

it('labels unlabeled questions in one structured call and reuses existing topics', function () {
    $conversation = Conversation::factory()->create();
    $workspace = $conversation->workspace;
    Message::factory()->for($conversation)->create(['content' => 'Old', 'topic' => 'Pricing']);
    $first = Message::factory()->for($conversation)->create(['content' => 'How much is a will?']);
    $second = Message::factory()->for($conversation)->create(['content' => 'hello']);
    $skipped = Message::factory()->for($conversation)->create(['content' => 'Where is your office?']);
    $answer = Message::factory()->for($conversation)->fromAssistant()->create();
    $this->ai->respondWithStructured(['labels' => [
        ['id' => $first->id, 'topic' => '  pricing '],
        ['id' => $second->id, 'topic' => 'Other'],
    ]]);

    $labeled = app(LabelQuestionTopics::class)->handle($workspace);

    expect($labeled)->toBe(3)
        ->and($first->fresh()->topic)->toBe('Pricing')
        ->and($second->fresh()->topic)->toBe('Other')
        ->and($skipped->fresh()->topic)->toBe('Other')
        ->and($answer->fresh()->topic)->toBeNull();

    $request = $this->ai->structuredRequests()[0];
    expect($request['request']->feature)->toBe(AiFeature::TopicLabeling)
        ->and($request['request']->system)->toContain('Existing topics (reuse one whenever it fits): Pricing.')
        ->and($request['request']->messages[0]->content)->toContain("{$first->id}: How much is a will?")
        ->and($request['schema']->schema['properties']['labels']['items']['additionalProperties'])->toBeFalse();
    expect(AiUsageLog::sole()->feature)->toBe(AiFeature::TopicLabeling);
});

it('does nothing when every question already has a topic', function () {
    $workspace = Workspace::factory()->create();

    expect(app(LabelQuestionTopics::class)->handle($workspace))->toBe(0);
    $this->ai->assertNothingSent();
});

it('queues labeling only for workspaces with unlabeled questions', function () {
    Queue::fake();
    $needsLabels = Message::factory()->create()->conversation->workspace;
    Message::factory()->create(['topic' => 'Pricing']);

    $this->artisan('insights:label-topics')->assertSuccessful();

    Queue::assertPushed(LabelTopics::class, 1);
    Queue::assertPushed(LabelTopics::class, fn (LabelTopics $job) => $job->workspace->is($needsLabels));
});
