<?php

use App\Enums\AiFeature;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\Message;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiUnavailableException;
use App\Services\AI\Testing\FakeAiClient;
use App\Services\VectorStore\VectorStore;

beforeEach(function () {
    $this->ai = app(AiManager::class)->fake();
    config(['chat.min_similarity' => 0.3]);
});

function indexedPassage(Workspace $workspace, string $content, string $title = 'Fee Policy', ?int $page = 1): DocumentChunk
{
    $document = Document::factory()->for($workspace)->create(['title' => $title]);
    $chunk = DocumentChunk::factory()->for($document)->create([
        'workspace_id' => $workspace->id,
        'content' => $content,
        'page_number' => $page,
    ]);
    app(VectorStore::class)->upsert([$chunk->id => FakeAiClient::vectorFor($content)], 'fake-embedding-model');

    return $chunk;
}

function askQuestion(Workspace $workspace, string $content, ?int $conversationId = null)
{
    return test()->actingAs($workspace->owner)->postJson(
        route('workspaces.chat.messages.store', $workspace),
        ['content' => $content, 'conversation_id' => $conversationId],
    );
}

it('answers from retrieved passages with citations', function () {
    $workspace = Workspace::factory()->create(['name' => 'Northwind Legal']);
    $chunk = indexedPassage($workspace, 'Initial consultations cost 150 dollars per hour at Northwind Legal.', page: 3);
    $this->ai->respondWith('An initial consultation costs $150 per hour [1].');

    $response = askQuestion($workspace, 'How much do initial consultations cost?');

    $response->assertCreated()
        ->assertJsonPath('question.role', 'user')
        ->assertJsonPath('answer.status', 'pending');

    $answer = Message::where('role', MessageRole::Assistant)->sole();
    expect($answer)
        ->status->toBe(MessageStatus::Complete)
        ->content->toBe('An initial consultation costs $150 per hour [1].')
        ->is_unanswered->toBeFalse()
        ->top_similarity->toBeGreaterThan(0.3)
        ->and($answer->citations)->toHaveCount(1)
        ->and($answer->citations[0])->toMatchArray([
            'marker' => 1,
            'chunk_id' => $chunk->id,
            'document_title' => 'Fee Policy',
            'page_number' => 3,
        ]);

    $request = $this->ai->chatRequests()[0];
    expect($request->feature)->toBe(AiFeature::Chat)
        ->and($request->system)->toContain('using only the reference passages')
        ->and($request->system)->toContain('<passage id="1" document="Fee Policy" page="3">')
        ->and($request->system)->toContain('Initial consultations cost 150 dollars per hour')
        ->and($request->messages[array_key_last($request->messages)]->content)->toBe('How much do initial consultations cost?');

    $conversation = Conversation::sole();
    expect($conversation)
        ->title->toBe('How much do initial consultations cost?')
        ->user_id->toBe($workspace->owner_id);
    $response->assertJsonPath('stream_url', route('workspaces.messages.stream', [$workspace, $answer]));
});

it('sends earlier messages along for follow-up questions', function () {
    $workspace = Workspace::factory()->create();
    indexedPassage($workspace, 'Initial consultations cost 150 dollars per hour. Children consultations are free.');
    $this->ai->respondWith('It costs $150 per hour [1].', 'Consultations for children are free [1].');

    $conversationId = askQuestion($workspace, 'How much do initial consultations cost?')->json('conversation.id');
    askQuestion($workspace, 'And for children?', $conversationId)->assertCreated();

    $followUp = $this->ai->chatRequests()[1];
    expect(array_map(fn ($message) => $message->content, $followUp->messages))->toBe([
        'How much do initial consultations cost?',
        'It costs $150 per hour [1].',
        'And for children?',
    ]);
    expect(Conversation::count())->toBe(1);
});

it('marks a question unanswered without calling the chat model when nothing relevant is found', function () {
    $workspace = Workspace::factory()->create(['name' => 'Bluepeak Clinic']);
    indexedPassage($workspace, 'Visiting hours are from nine until eight every day.');

    askQuestion($workspace, 'Do you offer veterinary treatment for parrots?')->assertCreated();

    $answer = Message::where('role', MessageRole::Assistant)->sole();
    expect($answer)
        ->is_unanswered->toBeTrue()
        ->status->toBe(MessageStatus::Complete)
        ->content->toContain("couldn't find information about that in Bluepeak Clinic's documents")
        ->citations->toBe([]);
    $this->ai->assertChatCount(0);
});

it('marks a question unanswered when the model says the passages do not cover it', function () {
    $workspace = Workspace::factory()->create();
    indexedPassage($workspace, 'Initial consultations cost 150 dollars per hour.');
    $this->ai->respondWith("[[NO_ANSWER]]\nI don't have details about weekend consultations. Please contact us directly.");

    askQuestion($workspace, 'Do initial consultations cost more on weekends?');

    expect(Message::where('role', MessageRole::Assistant)->sole())
        ->is_unanswered->toBeTrue()
        ->content->toBe("I don't have details about weekend consultations. Please contact us directly.")
        ->citations->toBe([]);
});

it('stores a friendly error when the AI fails', function () {
    $workspace = Workspace::factory()->create();
    indexedPassage($workspace, 'Initial consultations cost 150 dollars per hour.');
    $this->ai->respondWith(new AiUnavailableException('timeout', timedOut: true));

    askQuestion($workspace, 'How much do initial consultations cost?')->assertCreated();

    expect(Message::where('role', MessageRole::Assistant)->sole())
        ->status->toBe(MessageStatus::Failed)
        ->error_message->toBe('The assistant took too long to respond. Please try again.');
});

it('refuses new questions once the demo spend cap is reached', function () {
    config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 0.01]);
    AiUsageLog::factory()->costing(0.05)->create();
    $workspace = Workspace::factory()->create();

    askQuestion($workspace, 'Hello?')
        ->assertStatus(503)
        ->assertJsonPath('message', 'This demo has reached its AI usage limit for today. AI features will be back tomorrow. Thanks for trying it!');

    expect(Message::count())->toBe(0);
});

it('rate limits questions per user in demo mode', function () {
    config(['demo.enabled' => true, 'demo.limits.chat_messages_per_hour' => 2]);
    $workspace = Workspace::factory()->create();

    askQuestion($workspace, 'One?')->assertCreated();
    askQuestion($workspace, 'Two?')->assertCreated();
    askQuestion($workspace, 'Three?')
        ->assertTooManyRequests()
        ->assertJsonPath('message', 'You have reached the demo limit of questions per hour. Please try again later.');
});

it('validates the question', function () {
    $workspace = Workspace::factory()->create();

    askQuestion($workspace, '')->assertUnprocessable()->assertJsonValidationErrors(['content' => 'Type a question first.']);
    askQuestion($workspace, str_repeat('a', 1001))->assertJsonValidationErrors('content');
});

it('returns 404 for another user\'s workspace', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('workspaces.chat.messages.store', $workspace), ['content' => 'Hi?'])
        ->assertNotFound();
});

it('does not continue website conversations from the console', function () {
    $workspace = Workspace::factory()->create();
    $widgetConversation = Conversation::factory()->for($workspace)->fromWidget()->create();

    askQuestion($workspace, 'Hello?', $widgetConversation->id)->assertForbidden();
});

it('streams the answer as delta and done events', function () {
    $workspace = Workspace::factory()->create();
    indexedPassage($workspace, 'Initial consultations cost 150 dollars per hour.');
    $this->ai->respondWith('It costs $150 per hour [1].');
    $answerId = askQuestion($workspace, 'How much do initial consultations cost?')->json('answer.id');

    $stream = $this->actingAs($workspace->owner)
        ->get(route('workspaces.messages.stream', [$workspace, $answerId]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/event-stream; charset=utf-8')
        ->streamedContent();

    expect($stream)->toContain("event: delta\ndata: {\"offset\":0,\"text\":\"It costs $150 per hour [1].\"}")
        ->toContain('event: done')
        ->toContain('"status":"complete"')
        ->toContain('"document_title":"Fee Policy"');
});

it('returns 404 when streaming another workspace\'s message', function () {
    $message = Message::factory()->fromAssistant()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('workspaces.messages.stream', [$message->conversation->workspace, $message]))
        ->assertNotFound();
});
