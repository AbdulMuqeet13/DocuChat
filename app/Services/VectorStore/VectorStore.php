<?php

namespace App\Services\VectorStore;

/**
 * Storage and similarity search for chunk embeddings. The default implementation
 * keeps vectors in MySQL; swap the binding for a dedicated vector database later.
 */
interface VectorStore
{
    /**
     * Store (or replace) embeddings for existing chunks.
     *
     * @param  array<int, list<float>>  $vectorsByChunkId
     */
    public function upsert(array $vectorsByChunkId, string $model): void;

    /**
     * Remove every vector that belongs to a document.
     */
    public function deleteDocument(int $documentId): void;

    /**
     * Most similar chunks of a workspace's ready documents, best match first.
     *
     * @param  list<float>  $queryVector
     * @return list<VectorMatch>
     */
    public function search(int $workspaceId, array $queryVector, string $model, int $limit): array;
}
