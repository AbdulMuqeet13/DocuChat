<?php

namespace App\Policies;

use App\Enums\ConversationChannel;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    /**
     * The workspace owner can open console conversations; widget conversations are read-only in insights.
     */
    public function view(User $user, Conversation $conversation): Response
    {
        return $user->ownsWorkspace($conversation->workspace) ? Response::allow() : Response::denyAsNotFound();
    }

    public function reply(User $user, Conversation $conversation): Response
    {
        if (! $user->ownsWorkspace($conversation->workspace)) {
            return Response::denyAsNotFound();
        }

        return $conversation->channel === ConversationChannel::App
            ? Response::allow()
            : Response::deny('Website conversations cannot be continued from the console.');
    }

    public function delete(User $user, Conversation $conversation): Response
    {
        return $this->view($user, $conversation);
    }
}
