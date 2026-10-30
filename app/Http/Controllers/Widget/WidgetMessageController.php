<?php

namespace App\Http\Controllers\Widget;

use App\Actions\Chat\SendChatMessage;
use App\Enums\ConversationChannel;
use App\Http\Requests\WidgetMessageRequest;
use App\Http\Resources\MessageResource;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Exceptions\AiBudgetExceededException;
use App\Services\Widget\WidgetToken;
use Illuminate\Http\JsonResponse;

class WidgetMessageController extends WidgetController
{
    public function store(WidgetMessageRequest $request, SendChatMessage $sendChatMessage): JsonResponse
    {
        $workspace = $this->workspace($request);
        $visitorId = $this->visitorId($request);

        $conversation = $request->filled('conversation_id')
            ? $this->visitorConversation($workspace, $request->integer('conversation_id'), $visitorId)
            : null;

        AiUsageContext::set($workspace->id, null, $request->ip());

        try {
            $result = $sendChatMessage->handle(
                $workspace,
                $conversation,
                $request->string('content')->toString(),
                ConversationChannel::Widget,
                [
                    'visitor_id' => $visitorId,
                    'visitor_ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
                    'origin_domain' => $request->attributes->get('widgetOrigin'),
                ],
            );
        } catch (AiBudgetExceededException $exception) {
            return response()->json(['message' => $exception->userMessage()], 503);
        }

        $token = WidgetToken::for($result['answer'], $visitorId);

        return response()->json([
            'conversation_id' => $result['conversation']->id,
            'question' => (new MessageResource($result['question']))->resolve(),
            'answer' => (new MessageResource($result['answer']))->resolve(),
            'token' => $token,
            'stream_url' => route('widget.messages.stream', [
                'publicKey' => $workspace->public_key,
                'message' => $result['answer']->id,
                'visitor_id' => $visitorId,
                'token' => $token,
            ]),
        ], 201);
    }
}
