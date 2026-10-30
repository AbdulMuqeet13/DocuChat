<?php

namespace App\Services\Chat;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use Generator;
use Illuminate\Http\StreamedEvent;
use Illuminate\Support\Sleep;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Relays a queued answer to the browser as server-sent events:
 * "delta" events with new text (and its character offset, so a reconnecting
 * browser can't duplicate text), then one "done" event with the final message
 * (content, citations, status), or "done" with status "failed".
 */
class AnswerStreamResponder
{
    private const int POLL_INTERVAL_MS = 100;

    public function respond(Message $answer): StreamedResponse
    {
        return response()->eventStream(
            fn (): Generator => $this->events($answer),
            headers: ['X-Accel-Buffering' => 'no', 'Cache-Control' => 'no-cache'],
            endStreamWith: null,
        );
    }

    /**
     * @return Generator<int, StreamedEvent>
     */
    private function events(Message $answer): Generator
    {
        $stream = AnswerStream::for($answer->id);
        $sentLength = 0;
        $deadline = microtime(true) + (int) config('chat.stream_timeout_seconds');

        while (true) {
            $state = $stream->read();

            if ($state !== null && mb_strlen($state['text']) > $sentLength) {
                yield new StreamedEvent('delta', ['offset' => $sentLength, 'text' => mb_substr($state['text'], $sentLength)]);
                $sentLength = mb_strlen($state['text']);
            }

            if ($state === null || $state['done']) {
                $answer->refresh();

                if ($answer->status->isFinished()) {
                    yield new StreamedEvent('done', (new MessageResource($answer))->resolve());

                    return;
                }
            }

            if (microtime(true) > $deadline) {
                yield new StreamedEvent('done', [
                    ...(new MessageResource($answer))->resolve(),
                    'status' => 'failed',
                    'error_message' => 'The assistant is taking longer than expected. Please refresh in a moment.',
                ]);

                return;
            }

            Sleep::for(self::POLL_INTERVAL_MS)->milliseconds();
        }
    }
}
