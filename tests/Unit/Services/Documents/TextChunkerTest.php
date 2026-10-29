<?php

use App\Services\Documents\Chunking\TextChunker;
use App\Services\Documents\Chunking\TokenEstimator;
use App\Services\Documents\Extraction\ExtractedPage;

function paragraphOfTokens(int $tokens, string $word = 'alpha'): string
{
    // "alpha " is 6 characters, roughly 1.5 tokens.
    return trim(str_repeat($word.' ', (int) ($tokens * 4 / 6)));
}

it('keeps short text in a single chunk', function () {
    $chunks = (new TextChunker(800, 100))->chunk([new ExtractedPage(1, "Short intro.\n\nSecond paragraph.")]);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]->content)->toBe("Short intro.\n\nSecond paragraph.")
        ->and($chunks[0]->pageNumber)->toBe(1);
});

it('never exceeds the chunk size', function () {
    $pages = [new ExtractedPage(null, implode("\n\n", array_map(fn ($i) => paragraphOfTokens(120, "word{$i}"), range(1, 30))))];

    $chunks = (new TextChunker(400, 50))->chunk($pages);

    expect(count($chunks))->toBeGreaterThan(5);
    foreach ($chunks as $chunk) {
        expect($chunk->tokenCount)->toBeLessThanOrEqual(400 + 50);
    }
});

it('starts each chunk with the end of the previous one', function () {
    $sentences = implode(' ', array_map(fn ($i) => "Sentence number {$i} explains a policy detail.", range(1, 200)));

    $chunks = (new TextChunker(200, 40))->chunk([new ExtractedPage(null, $sentences)]);

    expect(count($chunks))->toBeGreaterThan(2);
    $lastWordsOfFirst = implode(' ', array_slice(explode(' ', $chunks[0]->content), -6));

    // ~40 tokens of overlap is far more than six words, so they open the next chunk.
    expect(mb_substr($chunks[1]->content, 0, 200))->toContain($lastWordsOfFirst);
});

it('attributes each chunk to the page its new content starts on', function () {
    $pages = [
        new ExtractedPage(1, paragraphOfTokens(150, 'first')),
        new ExtractedPage(2, paragraphOfTokens(150, 'second')),
        new ExtractedPage(3, paragraphOfTokens(150, 'third')),
    ];

    $chunks = (new TextChunker(200, 20))->chunk($pages);

    expect(array_map(fn ($chunk) => $chunk->pageNumber, $chunks))->toBe([1, 2, 3])
        ->and($chunks[1]->content)->toContain('second')
        ->and($chunks[2]->content)->toContain('third');
});

it('hard splits a single word longer than a chunk', function () {
    $chunks = (new TextChunker(50, 0))->chunk([new ExtractedPage(null, str_repeat('x', 1000))]);

    expect($chunks)->toHaveCount(5);
    foreach ($chunks as $chunk) {
        expect(TokenEstimator::estimate($chunk->content))->toBeLessThanOrEqual(50);
    }
});

it('returns no chunks for empty text', function () {
    expect((new TextChunker(800, 100))->chunk([new ExtractedPage(1, "  \n\n ")]))->toBe([]);
});

it('rejects an overlap that is not smaller than the chunk size', function () {
    new TextChunker(100, 100);
})->throws(InvalidArgumentException::class);
