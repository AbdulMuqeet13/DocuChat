<?php

namespace App\Jobs;

use App\Actions\Documents\IngestDocument;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Exceptions\AiException;
use App\Services\Documents\DocumentProcessingException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocument implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(public Document $document)
    {
        // Separate queue so long ingestion never delays live chat answers.
        $this->onQueue('documents');
    }

    /**
     * Seconds to wait before retrying after a transient AI failure.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [20, 90];
    }

    public function uniqueId(): string
    {
        return (string) $this->document->id;
    }

    public function handle(IngestDocument $ingest): void
    {
        $workspace = $this->document->workspace;
        AiUsageContext::set($workspace->id, $workspace->owner_id);

        try {
            $ingest->handle($this->document);
        } catch (DocumentProcessingException $exception) {
            Log::info("Document {$this->document->id} could not be processed: {$exception->getMessage()}");
            $this->markFailed($exception->userMessage());
        } catch (AiException $exception) {
            if ($exception->isTransient() && $this->attempts() < $this->tries) {
                throw $exception;
            }

            $this->markFailed($exception->userMessage());
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed($exception instanceof AiException
            ? $exception->userMessage()
            : 'Something went wrong while processing this document. Please try again.');
    }

    private function markFailed(string $message): void
    {
        $this->document->update([
            'status' => DocumentStatus::Failed,
            'error_message' => $message,
        ]);
    }
}
