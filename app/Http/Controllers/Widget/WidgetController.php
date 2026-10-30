<?php

namespace App\Http\Controllers\Widget;

use App\Enums\ConversationChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\WidgetMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\Branding\BrandingService;
use App\Services\Branding\ColorContrast;
use Illuminate\Http\Request;

/**
 * Shared helpers for the public widget API. The workspace is resolved (and the
 * calling website checked) by the ResolveWidgetWorkspace middleware.
 */
abstract class WidgetController extends Controller
{
    protected function workspace(Request $request): Workspace
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('widgetWorkspace');

        return $workspace;
    }

    protected function visitorId(Request $request): string
    {
        $visitorId = (string) $request->input('visitor_id', $request->query('visitor_id', ''));

        abort_unless(preg_match(WidgetMessageRequest::VISITOR_ID_PATTERN, $visitorId) === 1, 422, 'Invalid visitor.');

        return $visitorId;
    }

    /**
     * A widget conversation belongs to exactly one visitor of one workspace.
     */
    protected function visitorConversation(Workspace $workspace, int $conversationId, string $visitorId): Conversation
    {
        return $workspace->conversations()
            ->where('channel', ConversationChannel::Widget)
            ->where('visitor_id', $visitorId)
            ->findOrFail($conversationId);
    }

    protected function ensureVisitorOwns(Workspace $workspace, Message $message, string $visitorId): void
    {
        abort_unless(
            $message->workspace_id === $workspace->id && $message->conversation->visitor_id === $visitorId,
            404,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function appearance(Workspace $workspace, BrandingService $branding): array
    {
        return [
            'name' => $workspace->name,
            'assistant_name' => $workspace->assistant_name,
            'welcome_message' => $workspace->welcome_message,
            'brand_color' => $workspace->brand_color,
            'brand_foreground' => ColorContrast::foregroundFor($workspace->brand_color),
            'logo_url' => $workspace->logo_url,
            'starter_questions' => $workspace->starterQuestions()->pluck('question'),
            'powered_by' => $branding->saved()->name,
        ];
    }
}
