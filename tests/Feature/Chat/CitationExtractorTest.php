<?php

use App\Models\Document;
use App\Models\DocumentChunk;
use App\Services\Chat\CitationExtractor;
use App\Services\Chat\RetrievedPassage;

it('builds citations for markers the answer uses and drops unknown markers', function () {
    $document = Document::factory()->create(['title' => 'Fee Policy']);
    $first = DocumentChunk::factory()->for($document)->create(['workspace_id' => $document->workspace_id, 'chunk_index' => 0, 'page_number' => 2, 'content' => 'Consultations cost $150 per hour.']);
    $second = DocumentChunk::factory()->for($document)->create(['workspace_id' => $document->workspace_id, 'chunk_index' => 1, 'content' => 'Retainers are $2,000.']);
    $passages = [
        new RetrievedPassage(1, $first, 'Fee Policy', 0.8),
        new RetrievedPassage(2, $second, 'Fee Policy', 0.6),
    ];

    $result = (new CitationExtractor)->extract('A retainer is $2,000 [2]. Consultations are $150 an hour [1][7].', $passages);

    expect($result['content'])->toBe('A retainer is $2,000 [2]. Consultations are $150 an hour [1].')
        ->and($result['citations'])->toBe([
            ['marker' => 1, 'chunk_id' => $first->id, 'document_id' => $document->id, 'document_title' => 'Fee Policy', 'page_number' => 2, 'excerpt' => 'Consultations cost $150 per hour.'],
            ['marker' => 2, 'chunk_id' => $second->id, 'document_id' => $document->id, 'document_title' => 'Fee Policy', 'page_number' => null, 'excerpt' => 'Retainers are $2,000.'],
        ]);
});
