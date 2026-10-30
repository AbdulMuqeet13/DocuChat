<?php

namespace App\Http\Controllers;

use App\Actions\Chat\SyncStarterQuestions;
use App\Http\Requests\UpdateStarterQuestionsRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class StarterQuestionController extends Controller
{
    public function update(UpdateStarterQuestionsRequest $request, Workspace $workspace, SyncStarterQuestions $syncStarterQuestions): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        $syncStarterQuestions->handle($workspace, $request->questions());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Suggested questions saved.']);

        return back();
    }
}
