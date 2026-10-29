<?php

namespace App\Actions\Workspaces;

use App\Models\Workspace;
use App\Services\Branding\LogoStorage;

class DeleteWorkspace
{
    public function __construct(private LogoStorage $logos) {}

    public function handle(Workspace $workspace): void
    {
        $this->logos->delete($workspace->logo_path);

        $workspace->delete();
    }
}
