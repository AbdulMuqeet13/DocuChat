<?php

namespace App\Http\Controllers;

use App\Actions\Documents\RetryDocument;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DocumentRetryController extends Controller
{
    public function store(Workspace $workspace, Document $document, RetryDocument $retryDocument): RedirectResponse
    {
        Gate::authorize('retry', $document);

        if ($document->status !== DocumentStatus::Failed) {
            return back();
        }

        $retryDocument->handle($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Retrying “{$document->title}”."]);

        return back();
    }
}
