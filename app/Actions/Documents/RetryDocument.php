<?php

namespace App\Actions\Documents;

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;

class RetryDocument
{
    public function handle(Document $document): void
    {
        $document->update(['status' => DocumentStatus::Queued, 'error_message' => null]);

        ProcessDocument::dispatch($document);
    }
}
