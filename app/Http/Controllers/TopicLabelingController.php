<?php

namespace App\Http\Controllers;

use App\Jobs\LabelTopics;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TopicLabelingController extends Controller
{
    public function store(Workspace $workspace): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        LabelTopics::dispatch($workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grouping new questions into topics. This takes a few seconds.']);

        return back();
    }
}
