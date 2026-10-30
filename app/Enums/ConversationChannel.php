<?php

namespace App\Enums;

enum ConversationChannel: string
{
    case App = 'app';
    case Widget = 'widget';

    public function label(): string
    {
        return match ($this) {
            self::App => 'Chat console',
            self::Widget => 'Website widget',
        };
    }
}
