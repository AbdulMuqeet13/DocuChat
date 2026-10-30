<?php

namespace App\Http\Controllers\Widget;

use App\Models\Message;
use App\Services\Chat\AnswerStreamResponder;
use App\Services\Widget\WidgetToken;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WidgetStreamController extends WidgetController
{
    public function show(Request $request, string $publicKey, Message $message, AnswerStreamResponder $responder): StreamedResponse
    {
        $workspace = $this->workspace($request);
        $visitorId = $this->visitorId($request);

        $this->ensureVisitorOwns($workspace, $message, $visitorId);
        abort_unless(WidgetToken::verify($message, $visitorId, (string) $request->query('token')), 403);

        return $responder->respond($message);
    }
}
