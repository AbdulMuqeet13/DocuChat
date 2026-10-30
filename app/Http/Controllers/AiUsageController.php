<?php

namespace App\Http\Controllers;

use App\Services\Insights\AiUsageReport;
use App\Services\Insights\InsightsPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AiUsageController extends Controller
{
    public function show(Request $request, AiUsageReport $report): Response
    {
        Gate::authorize('view-ai-usage');

        $period = InsightsPeriod::fromRequest($request);

        return Inertia::render('admin/ai-usage', [
            'days' => $period->days,
            'periodOptions' => InsightsPeriod::ALLOWED_DAYS,
            'summary' => fn () => $report->summary($period),
            'costPerDay' => Inertia::defer(fn () => $report->costPerDay($period)),
            'byFeature' => Inertia::defer(fn () => $report->byFeature($period)),
            'byModel' => Inertia::defer(fn () => $report->byModel($period)),
            'recentCalls' => Inertia::defer(fn () => $report->recentCalls()),
        ]);
    }
}
