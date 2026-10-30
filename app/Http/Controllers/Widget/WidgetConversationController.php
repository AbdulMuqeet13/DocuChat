<?php

namespace App\Http\Controllers\Widget;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Services\Widget\WidgetToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Restores a visitor's conversation when they come back to the website.
 */
class WidgetConversationController extends WidgetController
{
    public function show(Request $request, string $publicKey, int $conversation): JsonResponse
    {
        $visitorId = $this->visitorId($request);
        $conversationModel = $this->visitorConversation($this->workspace($request), $conversation, $visitorId);

        $messages = $conversationModel->messages()->orderBy('id')->get();

        return response()->json([
            'conversation_id' => $conversationModel->id,
            'messages' => $messages->map(fn (Message $message): array => [
                ...(new MessageResource($message))->resolve(),
                'token' => WidgetToken::for($message, $visitorId),
            ])->all(),
        ]);
    }
}
