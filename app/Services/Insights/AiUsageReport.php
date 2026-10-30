<?php

namespace App\Services\Insights;

use App\Enums\AiCallStatus;
use App\Models\AiUsageLog;
use App\Services\AI\SpendGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Installation-wide AI spend and reliability, for administrators.
 */
class AiUsageReport
{
    public function __construct(private SpendGuard $spendGuard) {}

    /**
     * @return array{spent_today: float, daily_cap: float|null, cap_enabled: bool, period_cost: float, period_calls: int, period_tokens: int, failure_rate: float|null, average_cost_per_call: float|null}
     */
    public function summary(InsightsPeriod $period): array
    {
        $logs = $this->inPeriod($period);
        $calls = (clone $logs)->count();
        $failures = (clone $logs)->where('status', '!=', AiCallStatus::Success)->count();
        $cost = (float) (clone $logs)->sum('estimated_cost_usd');

        return [
            'spent_today' => round($this->spendGuard->spentToday(), 4),
            'daily_cap' => $this->spendGuard->isEnabled() ? $this->spendGuard->dailyCap() : null,
            'cap_enabled' => $this->spendGuard->isEnabled(),
            'period_cost' => round($cost, 4),
            'period_calls' => $calls,
            'period_tokens' => (int) (clone $logs)->sum(DB::raw('input_tokens + output_tokens')),
            'failure_rate' => $calls > 0 ? round($failures / $calls, 3) : null,
            'average_cost_per_call' => $calls > 0 ? round($cost / $calls, 5) : null,
        ];
    }

    /**
     * @return list<array{date: string, cost: float, calls: int}>
     */
    public function costPerDay(InsightsPeriod $period): array
    {
        $rows = $this->inPeriod($period)
            ->selectRaw('DATE(created_at) as day, SUM(estimated_cost_usd) as cost, COUNT(*) as calls')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return array_map(fn (string $date): array => [
            'date' => $date,
            'cost' => round((float) ($rows->get($date)?->getAttribute('cost') ?? 0), 4),
            'calls' => (int) ($rows->get($date)?->getAttribute('calls') ?? 0),
        ], $period->dates());
    }

    /**
     * @return list<array{feature: string, label: string, cost: float, calls: int, tokens: int}>
     */
    public function byFeature(InsightsPeriod $period): array
    {
        return array_values($this->inPeriod($period)
            ->select('feature', DB::raw('SUM(estimated_cost_usd) as cost'), DB::raw('COUNT(*) as calls'), DB::raw('SUM(input_tokens + output_tokens) as tokens'))
            ->groupBy('feature')
            ->orderByDesc('cost')
            ->get()
            ->map(fn (AiUsageLog $row): array => [
                'feature' => $row->feature->value,
                'label' => $row->feature->label(),
                'cost' => round((float) $row->getAttribute('cost'), 4),
                'calls' => (int) $row->getAttribute('calls'),
                'tokens' => (int) $row->getAttribute('tokens'),
            ])
            ->all());
    }

    /**
     * @return list<array{provider: string, model: string, cost: float, calls: int, average_ms: int}>
     */
    public function byModel(InsightsPeriod $period): array
    {
        return array_values($this->inPeriod($period)
            ->select('provider', 'model', DB::raw('SUM(estimated_cost_usd) as cost'), DB::raw('COUNT(*) as calls'), DB::raw('AVG(duration_ms) as average_ms'))
            ->groupBy('provider', 'model')
            ->orderByDesc('cost')
            ->get()
            ->map(fn (AiUsageLog $row): array => [
                'provider' => $row->provider,
                'model' => $row->model,
                'cost' => round((float) $row->getAttribute('cost'), 4),
                'calls' => (int) $row->getAttribute('calls'),
                'average_ms' => (int) round((float) $row->getAttribute('average_ms')),
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentCalls(int $limit = 25): array
    {
        return array_values(AiUsageLog::query()
            ->with('workspace:id,name')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (AiUsageLog $log): array => [
                'id' => $log->id,
                'feature' => $log->feature->label(),
                'workspace' => $log->workspace?->name,
                'model' => $log->model,
                'tokens' => $log->input_tokens + $log->output_tokens,
                'cost' => (float) $log->estimated_cost_usd,
                'duration_ms' => $log->duration_ms,
                'status' => $log->status->value,
                'error' => $log->error_message,
                'created_at' => $log->created_at->toIso8601String(),
            ])
            ->all());
    }

    /**
     * @return Builder<AiUsageLog>
     */
    private function inPeriod(InsightsPeriod $period): Builder
    {
        return AiUsageLog::query()->where('created_at', '>=', $period->start());
    }
}
