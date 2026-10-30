<?php

namespace App\Http\Controllers;

use App\Actions\Widget\UpdateAllowedDomains;
use App\Enums\ConversationChannel;
use App\Http\Requests\UpdateAllowedDomainsRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WidgetSettingsController extends Controller
{
    public function edit(Workspace $workspace): Response
    {
        Gate::authorize('update', $workspace);

        return Inertia::render('widget/edit', [
            'workspace' => $workspace,
            'embedCode' => sprintf(
                '<script src="%s" data-key="%s" async></script>',
                route('widget.script'),
                $workspace->public_key,
            ),
            'previewUrl' => route('workspaces.widget.preview', $workspace),
            'appHost' => parse_url((string) config('app.url'), PHP_URL_HOST),
            'widgetConversationCount' => $workspace->conversations()->where('channel', ConversationChannel::Widget)->count(),
        ]);
    }

    public function update(UpdateAllowedDomainsRequest $request, Workspace $workspace, UpdateAllowedDomains $updateAllowedDomains): RedirectResponse
    {
        Gate::authorize('update', $workspace);

        $updateAllowedDomains->handle($workspace, $request->domains());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Allowed websites saved.']);

        return back();
    }
}
