<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    public function viewAny(User $user, Workspace $workspace): Response
    {
        return $this->ownsWorkspace($user, $workspace);
    }

    public function create(User $user, Workspace $workspace): Response
    {
        $ownership = $this->ownsWorkspace($user, $workspace);

        if ($ownership->denied()) {
            return $ownership;
        }

        $limit = config('demo.limits.documents_per_workspace');

        if (config('demo.enabled') && $workspace->documents()->count() >= $limit) {
            return Response::deny("The demo allows up to {$limit} documents per workspace. Delete one to add another.");
        }

        return Response::allow();
    }

    public function view(User $user, Document $document): Response
    {
        return $this->ownsWorkspace($user, $document->workspace);
    }

    public function retry(User $user, Document $document): Response
    {
        return $this->ownsWorkspace($user, $document->workspace);
    }

    public function delete(User $user, Document $document): Response
    {
        return $this->ownsWorkspace($user, $document->workspace);
    }

    private function ownsWorkspace(User $user, Workspace $workspace): Response
    {
        return $user->ownsWorkspace($workspace) ? Response::allow() : Response::denyAsNotFound();
    }
}
