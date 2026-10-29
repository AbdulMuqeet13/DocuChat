<?php

namespace App\Enums;

enum AiCallStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case RateLimited = 'rate_limited';
    case Timeout = 'timeout';
}
