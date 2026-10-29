<?php

namespace App\Http\Controllers;

use App\Actions\Documents\ImportWebPage;
use App\Http\Requests\ImportWebPageRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class WebPageImportController extends Controller
{
    public function store(ImportWebPageRequest $request, Workspace $workspace, ImportWebPage $importWebPage): RedirectResponse
    {
        $importWebPage->handle($workspace, $request->string('url')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Web page added. Importing its text now.']);

        return to_route('workspaces.documents.index', $workspace);
    }
}
