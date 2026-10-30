<?php

namespace App\Http\Controllers;

use App\Actions\Chat\RecordFeedback;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Models\Message;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MessageFeedbackController extends Controller
{
    public function update(Request $request, Workspace $workspace, Message $message, RecordFeedback $recordFeedback): JsonResponse
    {
        Gate::authorize('view', $message->conversation);

        abort_if($message->role !== MessageRole::Assistant, 422, 'Only answers can be rated.');

        $validated = $request->validate([
            'feedback' => ['present', 'nullable', Rule::enum(MessageFeedback::class)],
        ]);

        $recordFeedback->handle($message, MessageFeedback::tryFrom((string) $validated['feedback']));

        return response()->json(['feedback' => $message->feedback?->value]);
    }
}
