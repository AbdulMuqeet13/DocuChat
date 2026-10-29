<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Documents\Web\HostResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Queue::fake();
    Storage::fake('local');
});

function ownedWorkspace(): Workspace
{
    return Workspace::factory()->create();
}

describe('index', function () {
    it('lists the workspace documents newest first', function () {
        $workspace = ownedWorkspace();
        $older = Document::factory()->for($workspace)->create(['created_at' => now()->subDay()]);
        $newer = Document::factory()->for($workspace)->failed()->create();
        Document::factory()->create();

        $this->actingAs($workspace->owner)
            ->get(route('workspaces.documents.index', $workspace))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/index')
                ->has('documents.data', 2)
                ->where('documents.data.0.id', $newer->id)
                ->where('documents.data.0.status', 'failed')
                ->where('documents.data.0.error_message', 'We could not read any text from this file.')
                ->where('documents.data.1.id', $older->id)
                ->missing('documents.data.0.storage_path'));
    });

    it('returns 404 for another user\'s workspace', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('workspaces.documents.index', ownedWorkspace()))
            ->assertNotFound();
    });
});

describe('store', function () {
    it('stores the upload under a random name and queues processing', function () {
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.store', $workspace), [
                'file' => UploadedFile::fake()->createWithContent('Patient FAQ.md', "# FAQ\n\nWe open at 8am."),
            ])
            ->assertRedirect(route('workspaces.documents.index', $workspace));

        $document = $workspace->documents()->sole();
        expect($document)
            ->title->toBe('Patient FAQ')
            ->original_filename->toBe('Patient FAQ.md')
            ->status->toBe(DocumentStatus::Queued)
            ->storage_path->toStartWith("documents/{$workspace->id}/")
            ->storage_path->toEndWith('.md')
            ->storage_path->not->toContain('Patient');
        Storage::disk('local')->assertExists($document->storage_path);
        Queue::assertPushed(ProcessDocument::class, fn (ProcessDocument $job) => $job->document->is($document));
    });

    it('rejects unsupported file types', function () {
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.store', $workspace), ['file' => UploadedFile::fake()->image('photo.png')])
            ->assertSessionHasErrors(['file' => 'Upload a PDF, Word (.docx), text (.txt) or Markdown (.md) file.']);

        Queue::assertNothingPushed();
    });

    it('rejects a renamed file whose content does not match its extension', function () {
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.store', $workspace), [
                'file' => UploadedFile::fake()->createWithContent('notes.txt.php', 'plain text'),
            ])
            ->assertSessionHasErrors('file');
    });

    it('rejects files over the demo size limit', function () {
        config(['demo.enabled' => true, 'demo.limits.max_file_size_kb' => 100]);
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.store', $workspace), [
                'file' => UploadedFile::fake()->create('big.pdf', 101, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['file' => 'Files can be up to 0.1 MB.']);
    });

    it('forbids uploads beyond the demo document limit', function () {
        config(['demo.enabled' => true, 'demo.limits.documents_per_workspace' => 1]);
        $workspace = ownedWorkspace();
        Document::factory()->for($workspace)->create();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.store', $workspace), [
                'file' => UploadedFile::fake()->createWithContent('extra.txt', 'text'),
            ])
            ->assertForbidden();

        expect($workspace->documents()->count())->toBe(1);
    });

    it('returns 404 when uploading into another user\'s workspace', function () {
        $workspace = ownedWorkspace();

        $this->actingAs(User::factory()->create())
            ->post(route('workspaces.documents.store', $workspace), [
                'file' => UploadedFile::fake()->createWithContent('x.txt', 'text'),
            ])
            ->assertNotFound();
    });
});

describe('web page import', function () {
    it('queues a public web page for import', function () {
        $this->mock(HostResolver::class)->shouldReceive('resolve')->with('www.northwind-legal.test')->andReturn(['93.184.216.34']);
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.web-pages.store', $workspace), ['url' => 'https://www.northwind-legal.test/fees'])
            ->assertRedirect(route('workspaces.documents.index', $workspace));

        expect($workspace->documents()->sole())
            ->source_url->toBe('https://www.northwind-legal.test/fees')
            ->title->toBe('northwind-legal.test/fees');
        Queue::assertPushed(ProcessDocument::class);
    });

    it('blocks addresses that resolve to private networks', function (string $url, array $addresses) {
        $this->mock(HostResolver::class)->shouldReceive('resolve')->andReturn($addresses);
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.web-pages.store', $workspace), ['url' => $url])
            ->assertSessionHasErrors(['url' => 'Only public websites can be imported.']);

        Queue::assertNothingPushed();
    })->with([
        'loopback' => ['http://127.0.0.1/admin', ['127.0.0.1']],
        'cloud metadata' => ['http://169.254.169.254/latest/meta-data', ['169.254.169.254']],
        'private network' => ['http://intranet.example.test', ['10.0.0.12']],
        'IPv6 loopback' => ['http://[::1]/', ['::1']],
        'localhost name' => ['http://localhost:8000', []],
    ]);

    it('rejects non-http addresses', function () {
        $workspace = ownedWorkspace();

        $this->actingAs($workspace->owner)
            ->post(route('workspaces.documents.web-pages.store', $workspace), ['url' => 'file:///etc/passwd'])
            ->assertSessionHasErrors(['url' => 'Enter a full web address starting with http:// or https://.']);
    });
});

describe('retry', function () {
    it('requeues a failed document', function () {
        $document = Document::factory()->failed()->create();

        $this->actingAs($document->workspace->owner)
            ->post(route('workspaces.documents.retry', [$document->workspace, $document]))
            ->assertRedirect();

        expect($document->fresh())
            ->status->toBe(DocumentStatus::Queued)
            ->error_message->toBeNull();
        Queue::assertPushed(ProcessDocument::class);
    });

    it('ignores documents that did not fail', function () {
        $document = Document::factory()->create();

        $this->actingAs($document->workspace->owner)
            ->post(route('workspaces.documents.retry', [$document->workspace, $document]));

        expect($document->fresh()->status)->toBe(DocumentStatus::Ready);
        Queue::assertNothingPushed();
    });
});

describe('show', function () {
    it('shows the document with its chunks in order', function () {
        $document = Document::factory()->create();
        DocumentChunk::factory()->for($document)->create(['workspace_id' => $document->workspace_id, 'chunk_index' => 1, 'content' => 'Second']);
        DocumentChunk::factory()->for($document)->create(['workspace_id' => $document->workspace_id, 'chunk_index' => 0, 'content' => 'First']);

        $this->actingAs($document->workspace->owner)
            ->get(route('workspaces.documents.show', [$document->workspace, $document]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('documents/show')
                ->where('document.id', $document->id)
                ->where('chunks.data.0.content', 'First')
                ->where('chunks.data.1.content', 'Second'));
    });

    it('returns 404 for a document from a different workspace in the URL', function () {
        $workspace = ownedWorkspace();
        $otherDocument = Document::factory()->create();

        $this->actingAs($workspace->owner)
            ->get(route('workspaces.documents.show', [$workspace, $otherDocument]))
            ->assertNotFound();
    });
});

describe('destroy', function () {
    it('deletes the document, its chunks and its file', function () {
        $workspace = ownedWorkspace();
        $path = UploadedFile::fake()->createWithContent('a.txt', 'text')->store("documents/{$workspace->id}", 'local');
        $document = Document::factory()->for($workspace)->create(['storage_path' => $path]);
        $chunk = DocumentChunk::factory()->for($document)->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)
            ->delete(route('workspaces.documents.destroy', [$workspace, $document]))
            ->assertRedirect(route('workspaces.documents.index', $workspace));

        $this->assertModelMissing($document);
        $this->assertModelMissing($chunk);
        Storage::disk('local')->assertMissing($path);
    });

    it('returns 404 for another user\'s document', function () {
        $document = Document::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('workspaces.documents.destroy', [$document->workspace, $document]))
            ->assertNotFound();

        $this->assertModelExists($document);
    });
});
