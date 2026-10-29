<?php

namespace App\Actions\Workspaces;

use App\Models\Workspace;
use App\Services\Branding\LogoStorage;
use Illuminate\Http\UploadedFile;

class UpdateWorkspace
{
    public function __construct(private LogoStorage $logos) {}

    public function handle(Workspace $workspace, WorkspaceSettings $settings, ?UploadedFile $logo = null, bool $removeLogo = false): Workspace
    {
        $logoPath = $workspace->logo_path;

        if ($logo !== null) {
            $logoPath = $this->logos->replace($logo, 'workspaces/'.$workspace->id, $logoPath);
        } elseif ($removeLogo) {
            $this->logos->delete($logoPath);
            $logoPath = null;
        }

        $workspace->update([...$settings->toAttributes(), 'logo_path' => $logoPath]);

        return $workspace;
    }
}
