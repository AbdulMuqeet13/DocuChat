<?php

namespace App\Services\Widget;

use App\Models\Message;

/**
 * Signs (message, visitor) pairs so an anonymous visitor can stream and rate only
 * their own answers. EventSource cannot send headers, so the token travels in the URL.
 */
final class WidgetToken
{
    public static function for(Message $message, string $visitorId): string
    {
        return hash_hmac('sha256', "widget-message|{$message->id}|{$visitorId}", (string) config('app.key'));
    }

    public static function verify(Message $message, string $visitorId, string $token): bool
    {
        return hash_equals(self::for($message, $visitorId), $token);
    }
}
