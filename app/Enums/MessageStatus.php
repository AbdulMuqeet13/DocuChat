<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Pending = 'pending';
    case Streaming = 'streaming';
    case Complete = 'complete';
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return $this === self::Complete || $this === self::Failed;
    }
}
