<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ConversationController extends Controller
{
    public function destroy(Workspace $workspace, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('delete', $conversation);

        $conversation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Conversation deleted.']);

        return to_route('workspaces.chat.index', $workspace);
    }
}
