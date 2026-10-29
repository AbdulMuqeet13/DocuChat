<?php

namespace App\Services\AI;

use App\Models\AiUsageLog;
use App\Services\AI\Exceptions\AiBudgetExceededException;

/**
 * Enforces the demo's daily global AI spend cap, based on the usage log.
 */
class SpendGuard
{
    public function isEnabled(): bool
    {
        return (bool) config('demo.enabled');
    }

    public function dailyCap(): float
    {
        return (float) config('demo.limits.daily_spend_cap_usd');
    }

    public function spentToday(): float
    {
        return (float) AiUsageLog::query()->today()->sum('estimated_cost_usd');
    }

    public function isExhausted(): bool
    {
        return $this->isEnabled() && $this->spentToday() >= $this->dailyCap();
    }

    /**
     * @throws AiBudgetExceededException
     */
    public function ensureWithinBudget(): void
    {
        if ($this->isExhausted()) {
            throw new AiBudgetExceededException(sprintf(
                'Daily AI spend cap of $%.2f reached ($%.4f spent today).',
                $this->dailyCap(),
                $this->spentToday(),
            ));
        }
    }
}
