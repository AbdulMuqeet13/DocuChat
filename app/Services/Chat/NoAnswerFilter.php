<?php

namespace App\Services\Chat;

/**
 * Watches a streamed answer for the model's "no answer" marker at the very
 * start. Text is held back only until we know whether the marker is present,
 * so normal answers still stream immediately and the marker is never shown.
 */
final class NoAnswerFilter
{
    public const string MARKER = '[[NO_ANSWER]]';

    private string $buffer = '';

    private bool $decided = false;

    private bool $unanswered = false;

    /**
     * Feed the next piece of streamed text; returns the text that may be shown now.
     */
    public function push(string $delta): string
    {
        if ($this->decided) {
            return $delta;
        }

        $this->buffer .= $delta;
        $trimmed = ltrim($this->buffer);

        if (str_starts_with($trimmed, self::MARKER)) {
            $this->decided = true;
            $this->unanswered = true;

            return $this->release(ltrim(substr($trimmed, strlen(self::MARKER))));
        }

        // Still a possible prefix of the marker: keep waiting for more text.
        if ($trimmed === '' || str_starts_with(self::MARKER, $trimmed)) {
            return '';
        }

        $this->decided = true;

        return $this->release($this->buffer);
    }

    /**
     * Call when the stream ends; returns any text still held back.
     */
    public function flush(): string
    {
        if ($this->decided) {
            return '';
        }

        $this->decided = true;

        return $this->release($this->buffer);
    }

    public function isUnanswered(): bool
    {
        return $this->unanswered;
    }

    /**
     * Strips the marker from complete (non-streamed) text.
     */
    public static function strip(string $text): string
    {
        $filter = new self;

        return $filter->push($text).$filter->flush();
    }

    private function release(string $text): string
    {
        $this->buffer = '';

        return $text;
    }
}
