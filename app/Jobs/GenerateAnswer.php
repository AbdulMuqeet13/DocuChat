<?php

namespace App\Jobs;

use App\Actions\Chat\AnswerQuestion;
use App\Enums\MessageStatus;
use App\Models\Message;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Exceptions\AiException;
use App\Services\Chat\AnswerStream;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateAnswer implements ShouldQueue
{
    use Queueable;

    /**
     * A visitor is watching this answer stream, so it runs once; the AI client
     * already retries rate limits and timeouts before giving up.
     */
    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public Message $answer) {}

    public function handle(AnswerQuestion $answerQuestion): void
    {
        $conversation = $this->answer->conversation;
        AiUsageContext::set($conversation->workspace_id, $conversation->user_id, AiUsageContext::ipAddress());

        try {
            $answerQuestion->handle($this->answer);
        } catch (AiException $exception) {
            $this->markFailed($exception->userMessage());
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed('Something went wrong while answering. Please try again.');
    }

    private function markFailed(string $message): void
    {
        $this->answer->update([
            'status' => MessageStatus::Failed,
            'error_message' => $message,
        ]);

        AnswerStream::for($this->answer->id)->finish();
    }
}
