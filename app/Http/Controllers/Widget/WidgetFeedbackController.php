<?php

namespace App\Http\Controllers\Widget;

use App\Actions\Chat\RecordFeedback;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Models\Message;
use App\Services\Widget\WidgetToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WidgetFeedbackController extends WidgetController
{
    public function update(Request $request, string $publicKey, Message $message, RecordFeedback $recordFeedback): JsonResponse
    {
        $workspace = $this->workspace($request);
        $visitorId = $this->visitorId($request);

        $this->ensureVisitorOwns($workspace, $message, $visitorId);
        abort_unless(WidgetToken::verify($message, $visitorId, (string) $request->input('token')), 403);
        abort_if($message->role !== MessageRole::Assistant, 422, 'Only answers can be rated.');

        $validated = $request->validate([
            'feedback' => ['present', 'nullable', Rule::enum(MessageFeedback::class)],
        ]);

        $recordFeedback->handle($message, MessageFeedback::tryFrom((string) $validated['feedback']));

        return response()->json(['feedback' => $message->feedback?->value]);
    }
}
