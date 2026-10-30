<?php

namespace App\Http\Controllers;

use App\Actions\Chat\SendChatMessage;
use App\Enums\ConversationChannel;
use App\Http\Requests\SendChatMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Exceptions\AiBudgetExceededException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ChatMessageController extends Controller
{
    public function store(SendChatMessageRequest $request, Workspace $workspace, SendChatMessage $sendChatMessage): JsonResponse
    {
        Gate::authorize('view', $workspace);

        $conversation = null;

        if ($request->filled('conversation_id')) {
            $conversation = $workspace->conversations()->findOrFail($request->integer('conversation_id'));
            Gate::authorize('reply', $conversation);
        }

        AiUsageContext::set($workspace->id, $request->user()->id, $request->ip());

        try {
            $result = $sendChatMessage->handle(
                $workspace,
                $conversation,
                $request->string('content')->toString(),
                ConversationChannel::App,
                ['user_id' => $request->user()->id],
            );
        } catch (AiBudgetExceededException $exception) {
            return response()->json(['message' => $exception->userMessage()], 503);
        }

        return response()->json($this->payload($workspace, $result['conversation'], $result), 201);
    }

    /**
     * @param  array{question: Message, answer: Message}  $result
     * @return array<string, mixed>
     */
    private function payload(Workspace $workspace, Conversation $conversation, array $result): array
    {
        return [
            'conversation' => $conversation->only(['id', 'title']),
            'question' => (new MessageResource($result['question']))->resolve(),
            'answer' => (new MessageResource($result['answer']))->resolve(),
            'stream_url' => route('workspaces.messages.stream', [$workspace, $result['answer']]),
        ];
    }
}
