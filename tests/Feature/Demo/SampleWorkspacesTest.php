<?php

use App\Actions\Demo\CloneWorkspace;
use App\Actions\Demo\SeedSampleWorkspaces;
use App\Enums\DocumentStatus;
use App\Enums\MessageRole;
use App\Models\Document;
use App\Models\Message;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\Chat\Retriever;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->ai = app(AiManager::class)->fake();
    $this->fixturePath = tempnam(sys_get_temp_dir(), 'fixture');
    unlink($this->fixturePath);
    config([
        'ai.embedding_model' => 'fake-embedding-model',
        'demo.embedding_fixture' => $this->fixturePath,
        'chat.min_similarity' => 0.2,
    ]);
});

afterEach(function () {
    @unlink($this->fixturePath);
});

it('seeds both fictional workspaces with indexed documents and a conversation history', function () {
    $admin = User::factory()->admin()->create();

    $workspaces = app(SeedSampleWorkspaces::class)->handle($admin);

    expect(array_map(fn (Workspace $workspace) => $workspace->name, $workspaces))->toBe(['Northwind Legal', 'Bluepeak Clinic']);

    foreach ($workspaces as $workspace) {
        expect($workspace->is_sample)->toBeTrue()
            ->and($workspace->starterQuestions()->count())->toBe(4)
            ->and($workspace->documents()->where('status', DocumentStatus::Ready)->count())->toBe(4)
            ->and($workspace->documents()->where('is_sample', true)->count())->toBe(4)
            ->and($workspace->conversations()->count())->toBeGreaterThan(10)
            ->and($workspace->messages()->where('is_unanswered', true)->count())->toBeGreaterThan(1)
            ->and($workspace->messages()->where('role', MessageRole::User)->whereNull('topic')->count())->toBe(0);
    }

    $answer = Message::query()->where('content', 'like', 'An initial consultation with a lawyer costs $150%')->sole();
    $citation = $answer->citations[0];
    expect($citation['document_title'])->toBe('Fees and Billing Policy')
        ->and($citation['excerpt'])->toContain('Initial Consultation')
        ->and(Document::find($citation['document_id'])->workspace_id)->toBe($answer->workspace_id);

    expect(Message::where('created_at', '<', now()->subDays(10))->exists())->toBeTrue();
});

it('caches sample embeddings so re-seeding sends no embedding requests', function () {
    $admin = User::factory()->admin()->create();
    app(SeedSampleWorkspaces::class)->handle($admin);
    $firstRunBatches = count($this->ai->embeddingBatches());

    expect($firstRunBatches)->toBeGreaterThan(0)
        ->and(file_exists($this->fixturePath))->toBeTrue();

    app(SeedSampleWorkspaces::class)->handle($admin);

    expect(count($this->ai->embeddingBatches()))->toBe($firstRunBatches);
});

it('lets the seeded assistant find the right passage for a typical question', function () {
    [$northwind] = app(SeedSampleWorkspaces::class)->handle(User::factory()->admin()->create());

    $result = app(Retriever::class)->retrieve($northwind, 'How much does an initial consultation cost?');

    expect($result['passages'])->not->toBeEmpty()
        ->and($result['passages'][0]->documentTitle)->toBe('Fees and Billing Policy');
});

it('clones a sample workspace without AI calls and remaps every reference', function () {
    [$template] = app(SeedSampleWorkspaces::class)->handle(User::factory()->admin()->create());
    $batchesBefore = count($this->ai->embeddingBatches());
    $visitor = User::factory()->sandbox()->create();

    $copy = app(CloneWorkspace::class)->handle($template, $visitor);

    expect(count($this->ai->embeddingBatches()))->toBe($batchesBefore)
        ->and($copy->owner_id)->toBe($visitor->id)
        ->and($copy->public_key)->not->toBe($template->public_key)
        ->and($copy->documents()->count())->toBe($template->documents()->count())
        ->and($copy->conversations()->count())->toBe($template->conversations()->count());

    $copiedDocument = $copy->documents()->first();
    expect($copiedDocument->storage_path)->toStartWith("documents/{$copy->id}/");
    Storage::disk('local')->assertExists($copiedDocument->storage_path);
    expect($copiedDocument->chunks()->first()->embedding)->not->toBeNull()
        ->and($copiedDocument->chunks()->first()->workspace_id)->toBe($copy->id);

    $citations = $copy->messages()->whereNotNull('citations')->get()->flatMap->citations;
    expect($citations)->not->toBeEmpty();
    foreach ($citations as $citation) {
        expect(Document::find($citation['document_id'])->workspace_id)->toBe($copy->id);
    }

    expect($template->fresh()->owner->is_admin)->toBeTrue();
});
