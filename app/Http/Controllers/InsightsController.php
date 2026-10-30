<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\Insights\InsightsPeriod;
use App\Services\Insights\WorkspaceInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InsightsController extends Controller
{
    public function show(Request $request, Workspace $workspace, WorkspaceInsights $insights): Response
    {
        Gate::authorize('view', $workspace);

        $period = InsightsPeriod::fromRequest($request);

        return Inertia::render('insights/show', [
            'workspace' => $workspace,
            'days' => $period->days,
            'periodOptions' => InsightsPeriod::ALLOWED_DAYS,
            'summary' => fn () => $insights->summary($workspace, $period),
            'questionsPerDay' => Inertia::defer(fn () => $insights->questionsPerDay($workspace, $period)),
            'topTopics' => Inertia::defer(fn () => $insights->topTopics($workspace, $period)),
            'unlabeledQuestions' => fn () => $insights->unlabeledQuestionCount($workspace),
            'feedback' => fn () => $insights->feedback($workspace, $period),
            'negativeFeedback' => Inertia::defer(fn () => $insights->recentNegativeFeedback($workspace, $period)),
            'unanswered' => Inertia::defer(fn () => $insights->unansweredQuestions($workspace, $period, 5)),
        ]);
    }
}
