<?php

namespace App\Services\AI;

use App\Services\AI\Data\TokenUsage;
use Illuminate\Support\Facades\Log;

class CostEstimator
{
    /**
     * Estimated USD cost from the per-million-token prices in config/ai.php.
     */
    public function estimate(string $model, TokenUsage $usage): float
    {
        $price = $this->priceFor($model);

        if ($price === null) {
            Log::warning("No AI pricing configured for model [{$model}]; cost recorded as 0. Add it to config/ai.php.");

            return 0.0;
        }

        return round(
            ($usage->inputTokens * $price['input'] + $usage->outputTokens * $price['output']) / 1_000_000,
            6,
        );
    }

    /**
     * Providers sometimes report a dated snapshot (e.g. "model-2026-01-01"); fall back to the longest configured prefix.
     *
     * @return array{input: float, output: float}|null
     */
    private function priceFor(string $model): ?array
    {
        /** @var array<string, array{input: float|int, output: float|int}> $pricing */
        $pricing = config('ai.pricing', []);

        $match = $pricing[$model] ?? collect($pricing)
            ->filter(fn (array $price, string $name): bool => str_starts_with($model, $name))
            ->sortByDesc(fn (array $price, string $name): int => strlen($name))
            ->first();

        return $match === null ? null : ['input' => (float) $match['input'], 'output' => (float) $match['output']];
    }
}
