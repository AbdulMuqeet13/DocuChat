<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\Insights\InsightsPeriod;
use App\Services\Insights\WorkspaceInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UnansweredQuestionController extends Controller
{
    public function index(Request $request, Workspace $workspace, WorkspaceInsights $insights): Response
    {
        Gate::authorize('view', $workspace);

        $period = InsightsPeriod::fromRequest($request);

        return Inertia::render('insights/unanswered', [
            'workspace' => $workspace,
            'days' => $period->days,
            'periodOptions' => InsightsPeriod::ALLOWED_DAYS,
            'questions' => $insights->unansweredQuestions($workspace, $period, 200),
        ]);
    }
}
