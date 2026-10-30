<?php

namespace App\Http\Controllers;

use App\Enums\ConversationChannel;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        return $this->render($request, $workspace, null);
    }

    public function show(Request $request, Workspace $workspace, Conversation $conversation): Response
    {
        Gate::authorize('reply', $conversation);

        return $this->render($request, $workspace, $conversation);
    }

    private function render(Request $request, Workspace $workspace, ?Conversation $conversation): Response
    {
        return Inertia::render('chat/show', [
            'workspace' => $workspace,
            'conversations' => $workspace->conversations()
                ->where('channel', ConversationChannel::App)
                ->where('user_id', $request->user()->id)
                ->orderByDesc('last_message_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'title', 'last_message_at']),
            'conversation' => $conversation?->only(['id', 'title']),
            'messages' => $conversation === null ? [] : MessageResource::collection(
                $conversation->messages()->orderBy('id')->get(),
            )->resolve(),
            'starterQuestions' => $workspace->starterQuestions()->pluck('question'),
            'hasReadyDocuments' => $workspace->documents()->ready()->exists(),
        ]);
    }
}
