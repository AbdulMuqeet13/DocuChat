<?php

namespace App\Actions\Chat;

use App\Enums\AiFeature;
use App\Enums\ConversationChannel;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiException;
use App\Services\Chat\AnswerStream;
use App\Services\Chat\CitationExtractor;
use App\Services\Chat\NoAnswerFilter;
use App\Services\Chat\PromptBuilder;
use App\Services\Chat\Retriever;

/**
 * Generates a grounded answer for a pending assistant message:
 * retrieve passages, stream the model's answer, then store it with citations.
 */
class AnswerQuestion
{
    public function __construct(
        private Retriever $retriever,
        private PromptBuilder $prompts,
        private CitationExtractor $citations,
        private AiManager $ai,
    ) {}

    /**
     * @throws AiException
     */
    public function handle(Message $answer): void
    {
        $conversation = $answer->conversation;
        $workspace = $conversation->workspace;
        $stream = AnswerStream::for($answer->id);

        $previous = $conversation->messages()
            ->where('id', '<', $answer->id)
            ->where('status', MessageStatus::Complete)
            ->orderByDesc('id')
            ->limit((int) config('chat.history_messages') + 1)
            ->get()
            ->reverse()
            ->values();

        /** @var Message $question */
        $question = $previous->pop();
        $history = array_values($previous->all());

        $answer->update(['status' => MessageStatus::Streaming]);

        $retrieval = $this->retriever->retrieve($workspace, $this->retrievalQuery($question->content, $history));

        if ($retrieval['passages'] === []) {
            $this->complete($answer, $stream, $this->noInformationReply($workspace), [], true, $retrieval['top_score']);

            return;
        }

        $request = $this->prompts->build(
            $workspace,
            $retrieval['passages'],
            $history,
            $question->content,
            $conversation->channel === ConversationChannel::Widget ? AiFeature::WidgetChat : AiFeature::Chat,
        );

        $filter = new NoAnswerFilter;
        $response = $this->ai->chat()->streamChat($request, function (string $delta) use ($filter, $stream): void {
            $stream->append($filter->push($delta));
        });
        $stream->append($filter->flush());

        $text = NoAnswerFilter::strip($response->text);

        if ($filter->isUnanswered()) {
            $this->complete($answer, $stream, trim($text) ?: $this->noInformationReply($workspace), [], true, $retrieval['top_score']);

            return;
        }

        ['content' => $content, 'citations' => $citations] = $this->citations->extract($text, $retrieval['passages']);

        $this->complete($answer, $stream, $content, $citations, false, $retrieval['top_score']);
    }

    /**
     * Follow-ups like "and for children?" need the previous question to find the right passages.
     *
     * @param  list<Message>  $history
     */
    private function retrievalQuery(string $question, array $history): string
    {
        $previousQuestion = collect($history)->last(fn (Message $message): bool => $message->role === MessageRole::User);

        return $previousQuestion === null ? $question : $previousQuestion->content."\n".$question;
    }

    private function noInformationReply(Workspace $workspace): string
    {
        return "I'm sorry, I couldn't find information about that in {$workspace->name}'s documents. Please contact {$workspace->name} directly and they'll be happy to help.";
    }

    /**
     * @param  list<array<string, mixed>>  $citations
     */
    private function complete(Message $answer, AnswerStream $stream, string $content, array $citations, bool $unanswered, ?float $topScore): void
    {
        $answer->update([
            'content' => $content,
            'citations' => $citations,
            'is_unanswered' => $unanswered,
            'top_similarity' => $topScore,
            'status' => MessageStatus::Complete,
            'error_message' => null,
        ]);

        $answer->conversation->update(['last_message_at' => now()]);

        $stream->finish();
    }
}
