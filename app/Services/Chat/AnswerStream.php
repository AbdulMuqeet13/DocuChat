<?php

namespace App\Services\Chat;

use Illuminate\Support\Facades\Cache;

/**
 * A short-lived buffer in the cache that connects the queued job generating an
 * answer with the SSE request streaming it to the browser. Writes are batched
 * so a fast model does not turn into hundreds of cache writes per second.
 */
class AnswerStream
{
    private const int TTL_SECONDS = 600;

    private const float FLUSH_INTERVAL_SECONDS = 0.1;

    private string $text = '';

    private float $lastFlushAt = 0.0;

    public function __construct(private int $messageId) {}

    public static function for(int $messageId): self
    {
        return new self($messageId);
    }

    public function open(): void
    {
        $this->text = '';
        $this->write(done: false);
    }

    public function append(string $delta): void
    {
        if ($delta === '') {
            return;
        }

        $this->text .= $delta;

        if (microtime(true) - $this->lastFlushAt >= self::FLUSH_INTERVAL_SECONDS) {
            $this->write(done: false);
        }
    }

    public function finish(): void
    {
        $this->write(done: true);
    }

    /**
     * @return array{text: string, done: bool}|null Null when no answer is being streamed.
     */
    public function read(): ?array
    {
        $state = Cache::get($this->key());

        if (! is_array($state) || ! is_string($state['text'] ?? null)) {
            return null;
        }

        return ['text' => $state['text'], 'done' => (bool) ($state['done'] ?? false)];
    }

    private function write(bool $done): void
    {
        Cache::put($this->key(), ['text' => $this->text, 'done' => $done], self::TTL_SECONDS);
        $this->lastFlushAt = microtime(true);
    }

    private function key(): string
    {
        return "chat:answer-stream:{$this->messageId}";
    }
}
