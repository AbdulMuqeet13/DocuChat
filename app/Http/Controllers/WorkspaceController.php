<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\CreateWorkspace;
use App\Actions\Workspaces\DeleteWorkspace;
use App\Actions\Workspaces\SwitchWorkspace;
use App\Actions\Workspaces\UpdateWorkspace;
use App\Enums\MessageRole;
use App\Http\Requests\StoreWorkspaceRequest;
use App\Http\Requests\UpdateStarterQuestionsRequest;
use App\Http\Requests\UpdateWorkspaceRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('workspaces/index', [
            'workspaces' => $request->user()->workspaces()->orderBy('name')->get(),
            'createPermission' => $this->createPermission($request),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('workspaces/create', [
            'isFirstWorkspace' => ! $request->user()->workspaces()->exists(),
            'createPermission' => $this->createPermission($request),
        ]);
    }

    public function store(StoreWorkspaceRequest $request, CreateWorkspace $createWorkspace): RedirectResponse
    {
        Gate::authorize('create', Workspace::class);

        $workspace = $createWorkspace->handle(
            $request->user(),
            $request->string('name')->toString(),
            $request->string('brand_color')->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Workspace “{$workspace->name}” created."]);

        return to_route('workspaces.show', $workspace);
    }

    public function show(Request $request, Workspace $workspace, SwitchWorkspace $switchWorkspace): Response
    {
        Gate::authorize('view', $workspace);

        $switchWorkspace->handle($request->user(), $workspace);

        return Inertia::render('workspaces/show', [
            'workspace' => $workspace,
            'overview' => fn (): array => [
                'documents' => $workspace->documents()->count(),
                'readyDocuments' => $workspace->documents()->ready()->count(),
                'questionsLast30Days' => $workspace->messages()
                    ->where('role', MessageRole::User)
                    ->where('created_at', '>=', now()->subDays(30))
                    ->count(),
                'unansweredLast30Days' => $workspace->messages()
                    ->where('is_unanswered', true)
                    ->where('created_at', '>=', now()->subDays(30))
                    ->count(),
                'hasConversations' => $workspace->conversations()->exists(),
                'allowedDomains' => count($workspace->allowed_domains),
            ],
        ]);
    }

    public function edit(Workspace $workspace): Response
    {
        Gate::authorize('update', $workspace);

        return Inertia::render('workspaces/edit', [
            'workspace' => $workspace,
            'starterQuestions' => $workspace->starterQuestions()->pluck('question'),
            'maxStarterQuestions' => UpdateStarterQuestionsRequest::MAX_QUESTIONS,
        ]);
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace, UpdateWorkspace $updateWorkspace): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        $updateWorkspace->handle(
            $workspace,
            $request->settings(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Workspace settings saved.']);

        return back();
    }

    public function destroy(Workspace $workspace, DeleteWorkspace $deleteWorkspace): RedirectResponse
    {
        Gate::authorize('delete', $workspace);

        $deleteWorkspace->handle($workspace);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Workspace “{$workspace->name}” deleted."]);

        return to_route('workspaces.index');
    }

    /**
     * @return array{allowed: bool, message: string|null}
     */
    private function createPermission(Request $request): array
    {
        $response = Gate::inspect('create', Workspace::class);

        return ['allowed' => $response->allowed(), 'message' => $response->message()];
    }
}
