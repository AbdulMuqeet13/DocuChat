<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;

class SwitchWorkspace
{
    public function handle(User $user, Workspace $workspace): void
    {
        if ($user->current_workspace_id === $workspace->id) {
            return;
        }

        $user->forceFill(['current_workspace_id' => $workspace->id])->save();
    }
}
