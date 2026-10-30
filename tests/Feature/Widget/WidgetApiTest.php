<?php

use App\Enums\ConversationChannel;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Models\AiUsageLog;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\Message;
use App\Models\StarterQuestion;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Testing\FakeAiClient;
use App\Services\VectorStore\VectorStore;
use App\Services\Widget\WidgetToken;

const SITE = 'https://www.northwind-legal.test';
const VISITOR = 'visitor_abcdefghijklmnop';

beforeEach(function () {
    $this->ai = app(AiManager::class)->fake();
    config(['chat.min_similarity' => 0.3]);
    $this->workspace = Workspace::factory()->create([
        'name' => 'Northwind Legal',
        'brand_color' => '#1e3a8a',
        'allowed_domains' => ['northwind-legal.test'],
    ]);
});

function widgetUrl(Workspace $workspace, string $path): string
{
    return "/widget/v1/{$workspace->public_key}/{$path}";
}

function fromSite(string $origin = SITE)
{
    return test()->withHeaders(['Origin' => $origin]);
}

function indexWidgetPassage(Workspace $workspace, string $content): void
{
    $document = Document::factory()->for($workspace)->create(['title' => 'Fee Guide']);
    $chunk = DocumentChunk::factory()->for($document)->create(['workspace_id' => $workspace->id, 'content' => $content]);
    app(VectorStore::class)->upsert([$chunk->id => FakeAiClient::vectorFor($content)], 'fake-embedding-model');
}

describe('config', function () {
    it('returns the workspace appearance with CORS headers', function () {
        StarterQuestion::factory()->for($this->workspace)->create(['question' => 'What are your fees?']);

        fromSite()->getJson(widgetUrl($this->workspace, 'config'))
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJson([
                'name' => 'Northwind Legal',
                'brand_color' => '#1e3a8a',
                'brand_foreground' => '#ffffff',
                'starter_questions' => ['What are your fees?'],
            ])
            ->assertJsonMissingPath('public_key');
    });

    it('rejects websites that are not allowed', function () {
        fromSite('https://copycat.test')->getJson(widgetUrl($this->workspace, 'config'))
            ->assertForbidden()
            ->assertJsonPath('message', 'This chat widget is not enabled for copycat.test.');
    });

    it('rejects requests without an origin', function () {
        $this->getJson(widgetUrl($this->workspace, 'config'))->assertForbidden();
    });

    it('returns 404 for an unknown key', function () {
        fromSite()->getJson('/widget/v1/ws_unknown/config')->assertNotFound();
    });
});

describe('messages', function () {
    it('starts a widget conversation and answers from the workspace documents', function () {
        indexWidgetPassage($this->workspace, 'Initial consultations cost 150 dollars per hour.');
        $this->ai->respondWith('Consultations cost $150 per hour [1].');

        $response = fromSite()->postJson(widgetUrl($this->workspace, 'messages'), [
            'content' => 'How much do initial consultations cost?',
            'visitor_id' => VISITOR,
        ]);

        $response->assertCreated();
        $conversation = Conversation::sole();
        expect($conversation)
            ->channel->toBe(ConversationChannel::Widget)
            ->visitor_id->toBe(VISITOR)
            ->origin_domain->toBe('www.northwind-legal.test')
            ->user_id->toBeNull()
            ->visitor_ip_hash->toHaveLength(64);

        $answer = Message::where('role', MessageRole::Assistant)->sole();
        expect($answer->content)->toBe('Consultations cost $150 per hour [1].');
        $response->assertJsonPath('token', WidgetToken::for($answer, VISITOR));
        expect($response->json('stream_url'))->toContain("/messages/{$answer->id}/stream")->toContain('token=');

        expect(AiUsageLog::where('feature', 'widget_chat')->sole())
            ->workspace_id->toBe($this->workspace->id)
            ->user_id->toBeNull();
    });

    it('continues only the visitor\'s own conversation', function () {
        $conversation = Conversation::factory()->for($this->workspace)->fromWidget('someone_elses_visitor_id')->create();

        fromSite()->postJson(widgetUrl($this->workspace, 'messages'), [
            'content' => 'Hello?',
            'visitor_id' => VISITOR,
            'conversation_id' => $conversation->id,
        ])->assertNotFound();
    });

    it('validates the visitor id', function () {
        fromSite()->postJson(widgetUrl($this->workspace, 'messages'), ['content' => 'Hi?', 'visitor_id' => 'short'])
            ->assertJsonValidationErrors('visitor_id');
    });

    it('limits questions per IP in demo mode', function () {
        config(['demo.enabled' => true, 'demo.limits.widget_messages_per_ip_per_hour' => 1]);

        fromSite()->postJson(widgetUrl($this->workspace, 'messages'), ['content' => 'One?', 'visitor_id' => VISITOR])->assertCreated();
        fromSite()->postJson(widgetUrl($this->workspace, 'messages'), ['content' => 'Two?', 'visitor_id' => VISITOR])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'You are sending messages very quickly. Please wait a moment and try again.');
    });

    it('explains when the daily AI budget is used up', function () {
        config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 0.01]);
        AiUsageLog::factory()->costing(0.02)->create();

        fromSite()->postJson(widgetUrl($this->workspace, 'messages'), ['content' => 'Hi?', 'visitor_id' => VISITOR])
            ->assertStatus(503)
            ->assertJsonPath('message', 'This demo has reached its AI usage limit for today. AI features will be back tomorrow. Thanks for trying it!');
    });
});

describe('stream', function () {
    it('streams the answer to the visitor holding the token', function () {
        indexWidgetPassage($this->workspace, 'Initial consultations cost 150 dollars per hour.');
        $this->ai->respondWith('It is $150 per hour [1].');
        $data = fromSite()->postJson(widgetUrl($this->workspace, 'messages'), ['content' => 'What do initial consultations cost?', 'visitor_id' => VISITOR])->json();

        $content = fromSite()->get($data['stream_url'])->assertOk()->streamedContent();

        expect($content)->toContain('event: done')->toContain('It is $150 per hour [1].');
    });

    it('rejects a wrong token', function () {
        $conversation = Conversation::factory()->for($this->workspace)->fromWidget(VISITOR)->create();
        $answer = Message::factory()->for($conversation)->fromAssistant()->create();

        fromSite()->get(widgetUrl($this->workspace, "messages/{$answer->id}/stream?visitor_id=".VISITOR.'&token=forged'))
            ->assertForbidden();
    });

    it('hides messages of other workspaces', function () {
        $foreign = Message::factory()->for(Conversation::factory()->fromWidget(VISITOR))->fromAssistant()->create();

        fromSite()->get(widgetUrl($this->workspace, "messages/{$foreign->id}/stream?visitor_id=".VISITOR.'&token='.WidgetToken::for($foreign, VISITOR)))
            ->assertNotFound();
    });
});

it('records feedback from the visitor who received the answer', function () {
    $conversation = Conversation::factory()->for($this->workspace)->fromWidget(VISITOR)->create();
    $answer = Message::factory()->for($conversation)->fromAssistant()->create();

    fromSite()->putJson(widgetUrl($this->workspace, "messages/{$answer->id}/feedback"), [
        'visitor_id' => VISITOR,
        'token' => WidgetToken::for($answer, VISITOR),
        'feedback' => 'up',
    ])->assertOk();

    expect($answer->fresh()->feedback)->toBe(MessageFeedback::Up);

    fromSite()->putJson(widgetUrl($this->workspace, "messages/{$answer->id}/feedback"), [
        'visitor_id' => VISITOR,
        'token' => 'forged',
        'feedback' => 'down',
    ])->assertForbidden();
});

it('restores a visitor\'s conversation with tokens for each message', function () {
    $conversation = Conversation::factory()->for($this->workspace)->fromWidget(VISITOR)->create();
    Message::factory()->for($conversation)->create(['content' => 'Fees?']);
    $answer = Message::factory()->for($conversation)->fromAssistant()->create(['content' => '$150 per hour.']);

    fromSite()->getJson(widgetUrl($this->workspace, "conversations/{$conversation->id}?visitor_id=".VISITOR))
        ->assertOk()
        ->assertJsonCount(2, 'messages')
        ->assertJsonPath('messages.1.content', '$150 per hour.')
        ->assertJsonPath('messages.1.token', WidgetToken::for($answer, VISITOR));

    fromSite()->getJson(widgetUrl($this->workspace, "conversations/{$conversation->id}?visitor_id=another_visitor_123456"))
        ->assertNotFound();
});
