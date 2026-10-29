<?php

namespace App\Services\Documents\Chunking;

/**
 * Cheap token estimate (~4 characters per token for English). Good enough for
 * sizing chunks; exact counts come back from the provider for billing.
 */
final class TokenEstimator
{
    public static function estimate(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 4);
    }
}
