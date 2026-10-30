<?php

namespace App\Http\Controllers;

use App\Enums\ConversationChannel;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InsightsConversationController extends Controller
{
    public function index(Request $request, Workspace $workspace): Response
    {
        Gate::authorize('view', $workspace);

        $filters = [
            'channel' => ConversationChannel::tryFrom((string) $request->query('channel'))?->value,
            'unanswered' => $request->boolean('unanswered'),
            'disliked' => $request->boolean('disliked'),
        ];

        $conversations = $workspace->conversations()
            ->when($filters['channel'], fn ($query, $channel) => $query->where('channel', $channel))
            ->when($filters['unanswered'], fn ($query) => $query->whereHas('messages', fn ($messages) => $messages->where('is_unanswered', true)))
            ->when($filters['disliked'], fn ($query) => $query->whereHas('messages', fn ($messages) => $messages->where('feedback', MessageFeedback::Down)))
            ->withCount([
                'messages as question_count' => fn ($query) => $query->where('role', MessageRole::User),
                'messages as unanswered_count' => fn ($query) => $query->where('is_unanswered', true),
                'messages as disliked_count' => fn ($query) => $query->where('feedback', MessageFeedback::Down),
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Conversation $conversation): array => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'channel' => $conversation->channel->value,
                'origin_domain' => $conversation->origin_domain,
                'question_count' => (int) $conversation->getAttribute('question_count'),
                'unanswered_count' => (int) $conversation->getAttribute('unanswered_count'),
                'disliked_count' => (int) $conversation->getAttribute('disliked_count'),
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            ]);

        return Inertia::render('insights/conversations/index', [
            'workspace' => $workspace,
            'conversations' => $conversations,
            'filters' => $filters,
        ]);
    }

    public function show(Workspace $workspace, Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        return Inertia::render('insights/conversations/show', [
            'workspace' => $workspace,
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'channel' => $conversation->channel->value,
                'origin_domain' => $conversation->origin_domain,
                'created_at' => $conversation->created_at?->toIso8601String(),
            ],
            'messages' => MessageResource::collection($conversation->messages()->orderBy('id')->get())->resolve(),
        ]);
    }
}
