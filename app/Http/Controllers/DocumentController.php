<?php

namespace App\Http\Controllers;

use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\UploadDocument;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        Gate::authorize('viewAny', [Document::class, $workspace]);

        $createPermission = Gate::inspect('create', [Document::class, $workspace]);

        return Inertia::render('documents/index', [
            'workspace' => $workspace,
            'documents' => DocumentResource::collection(
                $workspace->documents()->latest()->latest('id')->get(),
            ),
            'createPermission' => ['allowed' => $createPermission->allowed(), 'message' => $createPermission->message()],
            'uploadLimits' => [
                'maxFileSizeKb' => StoreDocumentRequest::maxFileSizeKb(),
                'extensions' => StoreDocumentRequest::EXTENSIONS,
            ],
        ]);
    }

    public function store(StoreDocumentRequest $request, Workspace $workspace, UploadDocument $uploadDocument): RedirectResponse
    {
        $document = $uploadDocument->handle($workspace, $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "“{$document->title}” uploaded. Processing has started."]);

        return to_route('workspaces.documents.index', $workspace);
    }

    public function show(Workspace $workspace, Document $document): Response
    {
        Gate::authorize('view', $document);

        return Inertia::render('documents/show', [
            'workspace' => $workspace,
            'document' => (new DocumentResource($document))->resolve(),
            'chunks' => Inertia::scroll(fn () => $document->chunks()
                ->orderBy('chunk_index')
                ->select(['id', 'chunk_index', 'page_number', 'content', 'token_count'])
                ->paginate(20)),
        ]);
    }

    public function destroy(Workspace $workspace, Document $document, DeleteDocument $deleteDocument): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $deleteDocument->handle($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => "“{$document->title}” deleted."]);

        return to_route('workspaces.documents.index', $workspace);
    }
}
