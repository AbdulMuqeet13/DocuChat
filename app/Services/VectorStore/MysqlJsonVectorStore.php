<?php

namespace App\Services\VectorStore;

use App\Enums\DocumentStatus;
use App\Models\DocumentChunk;
use Illuminate\Support\Facades\DB;

/**
 * Keeps normalized vectors as JSON on document_chunks and ranks them with a
 * brute-force dot product in PHP. Fine for demo scale (thousands of chunks per
 * workspace); beyond that, bind VectorStore to a real vector database.
 */
class MysqlJsonVectorStore implements VectorStore
{
    public function upsert(array $vectorsByChunkId, string $model): void
    {
        DB::transaction(function () use ($vectorsByChunkId, $model): void {
            foreach ($vectorsByChunkId as $chunkId => $vector) {
                DocumentChunk::query()->whereKey($chunkId)->update([
                    'embedding' => json_encode(VectorMath::normalize($vector)),
                    'embedding_model' => $model,
                ]);
            }
        });
    }

    public function deleteDocument(int $documentId): void
    {
        DocumentChunk::query()
            ->where('document_id', $documentId)
            ->update(['embedding' => null, 'embedding_model' => null]);
    }

    public function search(int $workspaceId, array $queryVector, string $model, int $limit): array
    {
        $query = VectorMath::normalize($queryVector);
        $best = [];

        DocumentChunk::query()
            ->toBase()
            ->select(['document_chunks.id', 'document_chunks.embedding'])
            ->join('documents', 'documents.id', '=', 'document_chunks.document_id')
            ->where('document_chunks.workspace_id', $workspaceId)
            ->where('document_chunks.embedding_model', $model)
            ->where('documents.status', DocumentStatus::Ready->value)
            ->orderBy('document_chunks.id')
            ->chunk(500, function ($rows) use ($query, $limit, &$best): void {
                foreach ($rows as $row) {
                    /** @var list<float>|null $vector */
                    $vector = json_decode((string) $row->embedding, true);

                    if (! is_array($vector)) {
                        continue;
                    }

                    $best[(int) $row->id] = VectorMath::dot($query, $vector);
                }

                // Keep memory flat: only the current top results survive each batch.
                arsort($best);
                $best = array_slice($best, 0, $limit, preserve_keys: true);
            });

        arsort($best);

        return array_map(
            fn (int $chunkId, float $score): VectorMatch => new VectorMatch($chunkId, $score),
            array_keys($best),
            $best,
        );
    }
}
