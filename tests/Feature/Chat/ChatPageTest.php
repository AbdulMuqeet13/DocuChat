<?php

use App\Enums\MessageFeedback;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\StarterQuestion;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the owner\'s console conversations and the starter questions', function () {
    $workspace = Workspace::factory()->create();
    $own = Conversation::factory()->for($workspace)->inConsole()->create();
    Conversation::factory()->for($workspace)->fromWidget()->create();
    StarterQuestion::factory()->for($workspace)->create(['question' => 'Where are you located?', 'position' => 1]);
    StarterQuestion::factory()->for($workspace)->create(['question' => 'What are your fees?', 'position' => 0]);

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.chat.index', $workspace))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('chat/show')
            ->has('conversations', 1)
            ->where('conversations.0.id', $own->id)
            ->where('starterQuestions', ['What are your fees?', 'Where are you located?'])
            ->where('messages', [])
            ->where('hasReadyDocuments', false));
});

it('opens a conversation with its messages in order', function () {
    $conversation = Conversation::factory()->inConsole()->create();
    $question = Message::factory()->for($conversation)->create(['content' => 'Fees?']);
    $answer = Message::factory()->for($conversation)->fromAssistant()->create(['content' => 'They start at $150.']);

    $this->actingAs($conversation->workspace->owner)
        ->get(route('workspaces.chat.show', [$conversation->workspace, $conversation]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversation.id', $conversation->id)
            ->where('messages.0.id', $question->id)
            ->where('messages.1.content', 'They start at $150.'));
});

it('returns 404 for a conversation of another workspace', function () {
    $workspace = Workspace::factory()->create();
    $foreign = Conversation::factory()->inConsole()->create();

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.chat.show', [$workspace, $foreign]))
        ->assertNotFound();
});

it('records and clears feedback on an answer', function () {
    $answer = Message::factory()->fromAssistant()->create();
    $workspace = $answer->conversation->workspace;
    $url = route('workspaces.messages.feedback', [$workspace, $answer]);

    $this->actingAs($workspace->owner)->putJson($url, ['feedback' => 'down'])->assertOk()->assertJsonPath('feedback', 'down');
    expect($answer->fresh())->feedback->toBe(MessageFeedback::Down)->feedback_at->not->toBeNull();

    $this->actingAs($workspace->owner)->putJson($url, ['feedback' => null])->assertOk();
    expect($answer->fresh())->feedback->toBeNull()->feedback_at->toBeNull();
});

it('rejects feedback on questions and unknown values', function () {
    $question = Message::factory()->create();
    $answer = Message::factory()->for($question->conversation)->fromAssistant()->create();
    $workspace = $question->conversation->workspace;

    $this->actingAs($workspace->owner)
        ->putJson(route('workspaces.messages.feedback', [$workspace, $question]), ['feedback' => 'up'])
        ->assertUnprocessable();
    $this->actingAs($workspace->owner)
        ->putJson(route('workspaces.messages.feedback', [$workspace, $answer]), ['feedback' => 'love'])
        ->assertJsonValidationErrors('feedback');
});

it('returns 404 when rating another user\'s answer', function () {
    $answer = Message::factory()->fromAssistant()->create();

    $this->actingAs(User::factory()->create())
        ->putJson(route('workspaces.messages.feedback', [$answer->conversation->workspace, $answer]), ['feedback' => 'up'])
        ->assertNotFound();
});

it('replaces the suggested questions in the given order, skipping blanks', function () {
    $workspace = Workspace::factory()->create();
    StarterQuestion::factory()->for($workspace)->create(['question' => 'Old question?']);

    $this->actingAs($workspace->owner)
        ->put(route('workspaces.starter-questions.update', $workspace), ['questions' => ['Second?', '', 'Third?']])
        ->assertRedirect();

    expect($workspace->starterQuestions()->pluck('question')->all())->toBe(['Second?', 'Third?']);
});

it('limits the number of suggested questions', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->put(route('workspaces.starter-questions.update', $workspace), ['questions' => array_fill(0, 7, 'Q?')])
        ->assertSessionHasErrors(['questions' => 'Add up to 6 suggested questions.']);
});

it('deletes a conversation', function () {
    $conversation = Conversation::factory()->inConsole()->create();
    $workspace = $conversation->workspace;

    $this->actingAs($workspace->owner)
        ->delete(route('workspaces.chat.destroy', [$workspace, $conversation]))
        ->assertRedirect(route('workspaces.chat.index', $workspace));

    $this->assertModelMissing($conversation);
});
