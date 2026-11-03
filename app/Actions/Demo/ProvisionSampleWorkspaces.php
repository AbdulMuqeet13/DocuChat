<?php

namespace App\Actions\Demo;

use App\Models\User;
use App\Models\Workspace;

/**
 * Gives a demo visitor their own copy of every sample workspace, so they can
 * explore, edit and delete freely without affecting anyone else.
 */
class ProvisionSampleWorkspaces
{
    public function __construct(private CloneWorkspace $cloneWorkspace) {}

    /**
     * @return list<Workspace>
     */
    public function handle(User $user): array
    {
        $copies = [];

        foreach (self::templates() as $template) {
            $copies[] = $this->cloneWorkspace->handle($template, $user);
        }

        if ($copies !== []) {
            $user->forceFill(['current_workspace_id' => $copies[0]->id])->save();
        }

        return $copies;
    }

    /**
     * The originals: sample workspaces owned by an administrator.
     *
     * @return list<Workspace>
     */
    public static function templates(): array
    {
        return array_values(Workspace::query()
            ->where('is_sample', true)
            ->whereHas('owner', fn ($query) => $query->where('is_admin', true))
            ->orderBy('id')
            ->get()
            ->all());
    }
}
