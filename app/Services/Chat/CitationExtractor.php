<?php

namespace App\Services\Chat;

use Illuminate\Support\Str;

/**
 * Turns the [n] markers in an answer into citation records and removes markers
 * that do not point at a passage we actually supplied.
 */
class CitationExtractor
{
    private const int EXCERPT_LENGTH = 1200;

    /**
     * @param  list<RetrievedPassage>  $passages
     * @return array{content: string, citations: list<array{marker: int, chunk_id: int, document_id: int, document_title: string, page_number: int|null, excerpt: string}>}
     */
    public function extract(string $answer, array $passages): array
    {
        $byMarker = [];

        foreach ($passages as $passage) {
            $byMarker[$passage->marker] = $passage;
        }

        preg_match_all('/\[(\d{1,2})\]/', $answer, $matches);
        $usedMarkers = array_values(array_unique(array_map('intval', $matches[1])));

        $content = (string) preg_replace_callback('/\s?\[(\d{1,2})\]/', function (array $match) use ($byMarker): string {
            return isset($byMarker[(int) $match[1]]) ? $match[0] : '';
        }, $answer);

        $citations = [];

        foreach ($usedMarkers as $marker) {
            if (! isset($byMarker[$marker])) {
                continue;
            }

            $passage = $byMarker[$marker];
            $citations[] = [
                'marker' => $marker,
                'chunk_id' => $passage->chunk->id,
                'document_id' => $passage->chunk->document_id,
                'document_title' => $passage->documentTitle,
                'page_number' => $passage->chunk->page_number,
                // A snapshot, so the citation still reads well if the document changes later.
                'excerpt' => Str::limit($passage->chunk->content, self::EXCERPT_LENGTH),
            ];
        }

        usort($citations, fn (array $a, array $b): int => $a['marker'] <=> $b['marker']);

        return ['content' => trim($content), 'citations' => $citations];
    }
}
