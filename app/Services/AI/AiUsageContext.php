<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Context;

/**
 * Attributes AI usage to a workspace, user and IP. Stored in Laravel's Context so
 * it also travels into queued jobs dispatched from the same request.
 */
final class AiUsageContext
{
    private const string WORKSPACE = 'ai.workspace_id';

    private const string USER = 'ai.user_id';

    private const string IP = 'ai.ip_address';

    public static function set(?int $workspaceId = null, ?int $userId = null, ?string $ipAddress = null): void
    {
        Context::addHidden([
            self::WORKSPACE => $workspaceId,
            self::USER => $userId,
            self::IP => $ipAddress,
        ]);
    }

    public static function workspaceId(): ?int
    {
        return Context::getHidden(self::WORKSPACE);
    }

    public static function userId(): ?int
    {
        return Context::getHidden(self::USER);
    }

    public static function ipAddress(): ?string
    {
        return Context::getHidden(self::IP);
    }
}
