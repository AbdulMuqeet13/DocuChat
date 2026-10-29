<?php

namespace App\Actions\Documents;

use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Support\Str;

class ImportWebPage
{
    public function handle(Workspace $workspace, string $url): Document
    {
        $document = $workspace->documents()->create([
            'source_type' => DocumentSourceType::Url,
            'source_url' => $url,
            'title' => Str::limit((string) preg_replace('#^https?://(www\.)?#i', '', $url), 200, ''),
            'mime_type' => 'text/html',
            'status' => DocumentStatus::Queued,
        ]);

        ProcessDocument::dispatch($document);

        return $document;
    }
}
