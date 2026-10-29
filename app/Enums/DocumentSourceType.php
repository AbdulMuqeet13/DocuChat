<?php

namespace App\Enums;

enum DocumentSourceType: string
{
    case Upload = 'upload';
    case Url = 'url';
}
