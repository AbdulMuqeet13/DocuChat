<?php

namespace App\Actions\Chat;

use App\Enums\ConversationChannel;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Jobs\GenerateAnswer;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\AI\Exceptions\AiBudgetExceededException;
use App\Services\AI\SpendGuard;
use App\Services\Chat\AnswerStream;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Records a question and queues the answer. Returns immediately; the answer
 * streams in through AnswerStream as the job generates it.
 */
class SendChatMessage
{
    public function __construct(private SpendGuard $spendGuard) {}

    /**
     * @param  array{user_id?: int|null, visitor_id?: string|null, visitor_ip_hash?: string|null, origin_domain?: string|null}  $participant
     * @return array{conversation: Conversation, question: Message, answer: Message}
     *
     * @throws AiBudgetExceededException
     */
    public function handle(
        Workspace $workspace,
        ?Conversation $conversation,
        string $question,
        ConversationChannel $channel,
        array $participant = [],
    ): array {
        // Fail fast with a friendly message instead of queueing an answer that cannot run.
        $this->spendGuard->ensureWithinBudget();

        $question = trim($question);

        [$conversation, $userMessage, $answer] = DB::transaction(function () use ($workspace, $conversation, $question, $channel, $participant): array {
            $conversation ??= $workspace->conversations()->create([
                'channel' => $channel,
                'user_id' => $participant['user_id'] ?? null,
                'visitor_id' => $participant['visitor_id'] ?? null,
                'visitor_ip_hash' => $participant['visitor_ip_hash'] ?? null,
                'origin_domain' => $participant['origin_domain'] ?? null,
                'title' => Str::limit($question, 80),
            ]);

            $conversation->update(['last_message_at' => now()]);

            $userMessage = $conversation->messages()->create([
                'workspace_id' => $workspace->id,
                'role' => MessageRole::User,
                'content' => $question,
                'status' => MessageStatus::Complete,
            ]);

            $answer = $conversation->messages()->create([
                'workspace_id' => $workspace->id,
                'role' => MessageRole::Assistant,
                'content' => '',
                'status' => MessageStatus::Pending,
            ]);

            return [$conversation, $userMessage, $answer];
        });

        AnswerStream::for($answer->id)->open();
        GenerateAnswer::dispatch($answer);

        return ['conversation' => $conversation, 'question' => $userMessage, 'answer' => $answer];
    }
}
