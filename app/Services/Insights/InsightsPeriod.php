<?php

namespace App\Services\Insights;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final readonly class InsightsPeriod
{
    public const array ALLOWED_DAYS = [7, 30, 90];

    public function __construct(public int $days) {}

    public static function fromRequest(Request $request): self
    {
        $days = $request->integer('days', 30);

        return new self(in_array($days, self::ALLOWED_DAYS, true) ? $days : 30);
    }

    public function start(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays($this->days - 1)->startOfDay();
    }

    /**
     * Every date in the period, oldest first, as Y-m-d strings.
     *
     * @return list<string>
     */
    public function dates(): array
    {
        $dates = [];

        for ($day = $this->start(); $day->lte(CarbonImmutable::now()); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }
}
