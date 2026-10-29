<?php

namespace App\Actions\Workspaces;

use App\Models\Document;
use App\Models\Workspace;
use App\Services\Branding\LogoStorage;
use Illuminate\Support\Facades\Storage;

class DeleteWorkspace
{
    public function __construct(private LogoStorage $logos) {}

    public function handle(Workspace $workspace): void
    {
        $this->logos->delete($workspace->logo_path);

        // Documents and chunks cascade in the database; uploaded files must be removed by hand.
        Storage::disk(Document::DISK)->deleteDirectory("documents/{$workspace->id}");

        $workspace->delete();
    }
}
