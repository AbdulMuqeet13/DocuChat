<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class CreateWorkspace
{
    public function handle(User $owner, string $name, string $brandColor): Workspace
    {
        return DB::transaction(function () use ($owner, $name, $brandColor): Workspace {
            $workspace = $owner->workspaces()->create([
                'name' => $name,
                'brand_color' => $brandColor,
                'assistant_name' => $name.' Assistant',
                'welcome_message' => "Hi there! I can answer questions about {$name}. What would you like to know?",
                'allowed_domains' => [],
            ]);

            $owner->forceFill(['current_workspace_id' => $workspace->id])->save();

            return $workspace;
        });
    }
}
