<?php

namespace App\Actions\Documents;

use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class UploadDocument
{
    public function handle(Workspace $workspace, UploadedFile $file): Document
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        // Random file names: never trust or reuse the uploaded name on disk.
        $path = $file->storeAs("documents/{$workspace->id}", Str::uuid().'.'.$extension, Document::DISK);

        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        $document = $workspace->documents()->create([
            'source_type' => DocumentSourceType::Upload,
            'title' => Str::limit(pathinfo($originalName, PATHINFO_FILENAME), 200, ''),
            'original_filename' => $originalName,
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'status' => DocumentStatus::Queued,
        ]);

        ProcessDocument::dispatch($document);

        return $document;
    }
}
