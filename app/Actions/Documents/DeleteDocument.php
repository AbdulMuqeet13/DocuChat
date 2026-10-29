<?php

namespace App\Actions\Documents;

use App\Models\Document;
use App\Services\VectorStore\VectorStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteDocument
{
    public function __construct(private VectorStore $vectors) {}

    public function handle(Document $document): void
    {
        DB::transaction(function () use ($document): void {
            $this->vectors->deleteDocument($document->id);
            $document->delete();
        });

        if ($document->storage_path !== null) {
            Storage::disk(Document::DISK)->delete($document->storage_path);
        }
    }
}
