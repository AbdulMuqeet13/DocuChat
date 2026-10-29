<?php

namespace App\Services\Documents\Chunking;

use App\Services\Documents\Extraction\ExtractedPage;
use InvalidArgumentException;

/**
 * Splits text into overlapping chunks of roughly `chunkSize` tokens.
 *
 * Text is broken into paragraphs (then sentences, then words when a piece is
 * still too large) and greedily packed into chunks. Each new chunk starts with
 * the last ~`overlap` tokens of the previous one so context is not lost at the
 * boundary. A chunk is attributed to the page it starts on.
 */
class TextChunker
{
    public function __construct(
        private int $chunkSize,
        private int $overlap,
    ) {
        if ($chunkSize < 50 || $overlap < 0 || $overlap >= $chunkSize) {
            throw new InvalidArgumentException('Chunk size must be at least 50 tokens and larger than the overlap.');
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            (int) config('documents.chunk_size_tokens'),
            (int) config('documents.chunk_overlap_tokens'),
        );
    }

    /**
     * @param  list<ExtractedPage>  $pages
     * @return list<TextChunk>
     */
    public function chunk(array $pages): array
    {
        $chunks = [];
        /** @var list<array{text: string, page: int|null, tokens: int}> $current */
        $current = [];
        $currentTokens = 0;

        foreach ($this->pieces($pages) as $piece) {
            if ($currentTokens + $piece['tokens'] > $this->chunkSize && $current !== []) {
                $chunks[] = $this->toChunk($current);
                $current = $this->overlapTail($current);
                $currentTokens = array_sum(array_column($current, 'tokens'));
            }

            $current[] = $piece;
            $currentTokens += $piece['tokens'];
        }

        if ($current !== [] && ($chunks === [] || $this->hasNewContent($current))) {
            $chunks[] = $this->toChunk($current);
        }

        return $chunks;
    }

    /**
     * Paragraph-sized pieces, each no larger than the chunk size.
     *
     * @param  list<ExtractedPage>  $pages
     * @return list<array{text: string, page: int|null, tokens: int, overlap?: bool}>
     */
    private function pieces(array $pages): array
    {
        $pieces = [];

        foreach ($pages as $page) {
            foreach (preg_split('/\n\s*\n/u', $page->text) ?: [] as $paragraph) {
                $paragraph = trim($paragraph);

                if ($paragraph === '') {
                    continue;
                }

                foreach ($this->fitToSize($paragraph) as $text) {
                    $pieces[] = ['text' => $text, 'page' => $page->number, 'tokens' => TokenEstimator::estimate($text)];
                }
            }
        }

        return $pieces;
    }

    /**
     * @return list<string>
     */
    private function fitToSize(string $text): array
    {
        if (TokenEstimator::estimate($text) <= $this->chunkSize) {
            return [$text];
        }

        $sentences = preg_split('/(?<=[.!?])\s+(?=\S)/u', $text) ?: [$text];

        if (count($sentences) > 1) {
            return $this->pack($sentences, ' ');
        }

        return $this->pack(preg_split('/\s+/u', $text) ?: [$text], ' ');
    }

    /**
     * Greedily join parts with $glue into strings no larger than the chunk size.
     *
     * @param  list<string>  $parts
     * @return list<string>
     */
    private function pack(array $parts, string $glue): array
    {
        $packed = [];
        $buffer = '';

        foreach ($parts as $part) {
            if (TokenEstimator::estimate($part) > $this->chunkSize) {
                if ($buffer !== '') {
                    $packed[] = $buffer;
                    $buffer = '';
                }

                // A single "word" longer than a chunk (e.g. a giant URL): hard split.
                foreach (mb_str_split($part, max(1, $this->chunkSize * 4)) as $slice) {
                    $packed[] = $slice;
                }

                continue;
            }

            $candidate = $buffer === '' ? $part : $buffer.$glue.$part;

            if (TokenEstimator::estimate($candidate) > $this->chunkSize) {
                $packed[] = $buffer;
                $buffer = $part;
            } else {
                $buffer = $candidate;
            }
        }

        if ($buffer !== '') {
            $packed[] = $buffer;
        }

        return $packed;
    }

    /**
     * The trailing words of the finished chunk that fit in the overlap budget, carried into the next chunk.
     *
     * @param  list<array{text: string, page: int|null, tokens: int, overlap?: bool}>  $pieces
     * @return list<array{text: string, page: int|null, tokens: int, overlap?: bool}>
     */
    private function overlapTail(array $pieces): array
    {
        if ($this->overlap === 0) {
            return [];
        }

        $last = $pieces[count($pieces) - 1];
        $words = preg_split('/\s+/u', implode(' ', array_column($pieces, 'text'))) ?: [];
        $tail = [];

        for ($index = count($words) - 1; $index >= 0; $index--) {
            $candidate = [$words[$index], ...$tail];

            if (TokenEstimator::estimate(implode(' ', $candidate)) > $this->overlap) {
                break;
            }

            $tail = $candidate;
        }

        if ($tail === []) {
            return [];
        }

        $text = implode(' ', $tail);

        return [['text' => $text, 'page' => $last['page'], 'tokens' => TokenEstimator::estimate($text), 'overlap' => true]];
    }

    /**
     * @param  list<array{text: string, page: int|null, tokens: int, overlap?: bool}>  $pieces
     */
    private function hasNewContent(array $pieces): bool
    {
        foreach ($pieces as $piece) {
            if (! ($piece['overlap'] ?? false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{text: string, page: int|null, tokens: int, overlap?: bool}>  $pieces
     */
    private function toChunk(array $pieces): TextChunk
    {
        $content = implode("\n\n", array_column($pieces, 'text'));
        $firstNewPiece = collect($pieces)->first(fn (array $piece): bool => ! ($piece['overlap'] ?? false)) ?? $pieces[0];

        return new TextChunk($content, $firstNewPiece['page'], TokenEstimator::estimate($content));
    }
}
