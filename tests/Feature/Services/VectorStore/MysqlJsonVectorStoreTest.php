<?php

use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\Workspace;
use App\Services\VectorStore\MysqlJsonVectorStore;

function chunkWithVector(Document $document, array $vector, string $model = 'embed-model'): DocumentChunk
{
    $chunk = DocumentChunk::factory()->for($document)->create([
        'workspace_id' => $document->workspace_id,
        'chunk_index' => DocumentChunk::where('document_id', $document->id)->count(),
    ]);
    (new MysqlJsonVectorStore)->upsert([$chunk->id => $vector], $model);

    return $chunk;
}

it('ranks chunks by cosine similarity, best first', function () {
    $document = Document::factory()->create();
    $exact = chunkWithVector($document, [1.0, 0.0, 0.0]);
    $close = chunkWithVector($document, [0.8, 0.2, 0.0]);
    chunkWithVector($document, [0.0, 0.0, 1.0]);

    $matches = (new MysqlJsonVectorStore)->search($document->workspace_id, [2.0, 0.0, 0.0], 'embed-model', 2);

    expect(array_map(fn ($match) => $match->chunkId, $matches))->toBe([$exact->id, $close->id])
        ->and($matches[0]->score)->toEqualWithDelta(1.0, 0.0001);
});

it('only searches ready documents of the same workspace and embedding model', function () {
    $workspace = Workspace::factory()->create();
    $ready = Document::factory()->for($workspace)->create();
    $match = chunkWithVector($ready, [1.0, 0.0]);
    chunkWithVector(Document::factory()->for($workspace)->queued()->create(), [1.0, 0.0]);
    chunkWithVector(Document::factory()->create(), [1.0, 0.0]);
    chunkWithVector($ready, [1.0, 0.0], model: 'old-model');

    $matches = (new MysqlJsonVectorStore)->search($workspace->id, [1.0, 0.0], 'embed-model', 10);

    expect(array_map(fn ($match) => $match->chunkId, $matches))->toBe([$match->id]);
});

it('stores normalized vectors and clears them when a document is removed', function () {
    $document = Document::factory()->create();
    $chunk = chunkWithVector($document, [3.0, 4.0]);

    expect($chunk->fresh()->embedding)->toEqualWithDelta([0.6, 0.8], 0.0001);

    (new MysqlJsonVectorStore)->deleteDocument($document->id);

    expect($chunk->fresh()->embedding)->toBeNull();
});
