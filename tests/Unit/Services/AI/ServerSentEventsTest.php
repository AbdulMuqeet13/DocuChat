<?php

use App\Services\AI\Support\ServerSentEvents;
use GuzzleHttp\Psr7\Utils;

it('parses named events, multi-line data and ignores comments', function () {
    $body = Utils::streamFor(": keep-alive\n\nevent: delta\ndata: line one\ndata: line two\n\ndata: {\"ok\":true}\r\n\r\n");

    expect(iterator_to_array(ServerSentEvents::from($body), false))->toBe([
        ['event' => 'delta', 'data' => "line one\nline two"],
        ['event' => null, 'data' => '{"ok":true}'],
    ]);
});

it('emits a trailing event without a final blank line', function () {
    $body = Utils::streamFor('data: last');

    expect(iterator_to_array(ServerSentEvents::from($body), false))->toBe([
        ['event' => null, 'data' => 'last'],
    ]);
});
