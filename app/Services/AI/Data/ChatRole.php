<?php

namespace App\Services\AI\Data;

enum ChatRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
