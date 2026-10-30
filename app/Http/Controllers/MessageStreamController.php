<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Workspace;
use App\Services\Chat\AnswerStreamResponder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageStreamController extends Controller
{
    public function show(Workspace $workspace, Message $message, AnswerStreamResponder $responder): StreamedResponse
    {
        Gate::authorize('view', $message->conversation);

        return $responder->respond($message);
    }
}
