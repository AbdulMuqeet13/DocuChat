<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;

class WorkspacePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Workspace $workspace): Response
    {
        return $this->owner($user, $workspace);
    }

    public function create(User $user): Response
    {
        $limit = config('demo.limits.workspaces_per_user');

        if (config('demo.enabled') && $user->workspaces()->count() >= $limit) {
            return Response::deny("The demo allows up to {$limit} workspaces per account. Delete one to create another.");
        }

        return Response::allow();
    }

    public function update(User $user, Workspace $workspace): Response
    {
        return $this->owner($user, $workspace);
    }

    public function delete(User $user, Workspace $workspace): Response
    {
        return $this->owner($user, $workspace);
    }

    /**
     * Other users' workspaces respond as "not found" so their existence is not revealed.
     */
    private function owner(User $user, Workspace $workspace): Response
    {
        return $user->ownsWorkspace($workspace) ? Response::allow() : Response::denyAsNotFound();
    }
}
