<?php

namespace App\Services\AI\Support;

use Generator;
use Psr\Http\Message\StreamInterface;

/**
 * Incrementally parses a text/event-stream body into events.
 */
final class ServerSentEvents
{
    /**
     * @return Generator<int, array{event: string|null, data: string}>
     */
    public static function from(StreamInterface $body): Generator
    {
        $buffer = '';
        $event = null;
        $data = [];

        while (! $body->eof()) {
            $buffer .= $body->read(8192);

            while (($newline = strpos($buffer, "\n")) !== false) {
                $line = rtrim(substr($buffer, 0, $newline), "\r");
                $buffer = substr($buffer, $newline + 1);

                if ($line === '') {
                    if ($data !== []) {
                        yield ['event' => $event, 'data' => implode("\n", $data)];
                    }

                    $event = null;
                    $data = [];

                    continue;
                }

                self::applyField($line, $event, $data);
            }
        }

        if ($buffer !== '') {
            self::applyField(rtrim($buffer, "\r"), $event, $data);
        }

        if ($data !== []) {
            yield ['event' => $event, 'data' => implode("\n", $data)];
        }
    }

    /**
     * @param  list<string>  $data
     */
    private static function applyField(string $line, ?string &$event, array &$data): void
    {
        if (str_starts_with($line, ':')) {
            return;
        }

        [$field, $value] = array_pad(explode(':', $line, 2), 2, '');
        $value = ltrim($value, ' ');

        match ($field) {
            'event' => $event = $value,
            'data' => $data[] = $value,
            default => null,
        };
    }
}
