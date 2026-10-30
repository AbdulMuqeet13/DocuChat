<?php

namespace App\Actions\Chat;

use App\Enums\MessageFeedback;
use App\Models\Message;

class RecordFeedback
{
    public function handle(Message $answer, ?MessageFeedback $feedback): void
    {
        $answer->update([
            'feedback' => $feedback,
            'feedback_at' => $feedback === null ? null : now(),
        ]);
    }
}
