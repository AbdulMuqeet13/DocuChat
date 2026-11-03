<?php

namespace App\Actions\Documents;

use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AI\AiClient;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiException;
use App\Services\Documents\Chunking\TextChunk;
use App\Services\Documents\Chunking\TextChunker;
use App\Services\Documents\DocumentProcessingException;
use App\Services\Documents\Extraction\ExtractedPage;
use App\Services\Documents\Extraction\TextCleaner;
use App\Services\Documents\Extraction\TextExtractor;
use App\Services\VectorStore\VectorStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The document pipeline: extract text, clean it, split it into overlapping
 * chunks, embed each chunk and store the vectors. Embedding happens before any
 * write so a failure never leaves a half-indexed document.
 */
class IngestDocument
{
    public function __construct(
        private TextExtractor $extractor,
        private TextCleaner $cleaner,
        private TextChunker $chunker,
        private AiManager $ai,
        private VectorStore $vectors,
    ) {}

    /**
     * @param  AiClient|null  $embedder  Override the embeddings client (the demo seeder uses a cached fixture).
     *
     * @throws DocumentProcessingException
     * @throws AiException
     */
    public function handle(Document $document, ?AiClient $embedder = null): void
    {
        $document->update(['status' => DocumentStatus::Processing, 'error_message' => null]);

        $extracted = $this->extractor->extract($document);

        $pages = array_map(
            fn (ExtractedPage $page): ExtractedPage => new ExtractedPage($page->number, $this->cleaner->clean($page->text)),
            $extracted->pages,
        );

        $chunks = $this->chunker->chunk($pages);

        if ($chunks === []) {
            throw new DocumentProcessingException(
                $document->format() === 'pdf'
                    ? 'We could not find any text in this PDF. Scanned documents (images of text) are not supported yet.'
                    : 'We could not find any text in this document.',
            );
        }

        [$vectors, $model] = $this->embed($chunks, $embedder ?? $this->ai->embeddings());

        DB::transaction(function () use ($document, $chunks, $vectors, $model, $extracted, $pages): void {
            $document->chunks()->delete();

            $now = now();
            $document->chunks()->insert(array_map(fn (TextChunk $chunk, int $index): array => [
                'document_id' => $document->id,
                'workspace_id' => $document->workspace_id,
                'chunk_index' => $index,
                'page_number' => $chunk->pageNumber,
                'content' => $chunk->content,
                'token_count' => $chunk->tokenCount,
                'created_at' => $now,
            ], $chunks, array_keys($chunks)));

            $chunkIds = $document->chunks()->orderBy('chunk_index')->pluck('id')->all();
            $this->vectors->upsert(array_combine($chunkIds, $vectors), $model);

            $document->update([
                'status' => DocumentStatus::Ready,
                'title' => $this->title($document, $extracted->title),
                'chunk_count' => count($chunks),
                'page_count' => $extracted->pageCount,
                'character_count' => array_sum(array_map(fn (ExtractedPage $page): int => mb_strlen($page->text), $pages)),
                'processed_at' => now(),
            ]);
        });
    }

    /**
     * @param  list<TextChunk>  $chunks
     * @return array{list<list<float>>, string}
     */
    private function embed(array $chunks, AiClient $client): array
    {
        $vectors = [];
        $model = $client->model();

        foreach (array_chunk($chunks, max(1, (int) config('documents.embedding_batch_size'))) as $batch) {
            $response = $client->embed(array_map(fn (TextChunk $chunk): string => $chunk->content, $batch));
            array_push($vectors, ...$response->vectors);
            $model = $response->model;
        }

        return [$vectors, $model];
    }

    /**
     * Web pages are imported under their URL until we can read the page's own title.
     */
    private function title(Document $document, ?string $extractedTitle): string
    {
        if ($document->source_type === DocumentSourceType::Url && $extractedTitle !== null) {
            return Str::limit($extractedTitle, 200, '');
        }

        return $document->title;
    }
}
