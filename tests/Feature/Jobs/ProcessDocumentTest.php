<?php

use App\Actions\Documents\IngestDocument;
use App\Enums\AiFeature;
use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\AiUsageLog;
use App\Models\Document;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Testing\FakeAiClient;
use App\Services\Documents\Web\HostResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

beforeEach(function () {
    Storage::fake('local');
    $this->ai = app(AiManager::class)->fake();
});

function uploadedDocument(string $filename, string $contents, ?Workspace $workspace = null): Document
{
    $workspace ??= Workspace::factory()->create();
    $path = "documents/{$workspace->id}/".Str::uuid().'.'.pathinfo($filename, PATHINFO_EXTENSION);
    Storage::disk('local')->put($path, $contents);

    return Document::factory()->for($workspace)->queued()->create([
        'original_filename' => $filename,
        'storage_path' => $path,
        'title' => pathinfo($filename, PATHINFO_FILENAME),
    ]);
}

it('extracts, chunks and embeds a text document', function () {
    config(['documents.chunk_size_tokens' => 60, 'documents.chunk_overlap_tokens' => 10]);
    $paragraphs = implode("\n\n", array_map(fn ($i) => "Paragraph {$i} describes appointment rule number {$i} for patients in detail.", range(1, 12)));
    $document = uploadedDocument('appointment-policy.txt', $paragraphs);

    ProcessDocument::dispatchSync($document);

    $document->refresh();
    expect($document)
        ->status->toBe(DocumentStatus::Ready)
        ->chunk_count->toBeGreaterThan(2)
        ->processed_at->not->toBeNull();

    $chunks = $document->chunks()->orderBy('chunk_index')->get();
    expect($chunks)->toHaveCount($document->chunk_count)
        ->and($chunks->first()->content)->toStartWith('Paragraph 1 describes')
        ->and($chunks->pluck('embedding_model')->unique()->all())->toBe(['fake-embedding-model'])
        ->and($chunks->first()->embedding)->toHaveCount(FakeAiClient::EMBEDDING_DIMENSIONS);

    expect(AiUsageLog::sole())
        ->feature->toBe(AiFeature::Embedding)
        ->workspace_id->toBe($document->workspace_id)
        ->user_id->toBe($document->workspace->owner_id);
});

it('embeds chunks in batches', function () {
    config(['documents.chunk_size_tokens' => 50, 'documents.chunk_overlap_tokens' => 0, 'documents.embedding_batch_size' => 2]);
    $document = uploadedDocument('faq.md', implode("\n\n", array_map(fn ($i) => str_repeat("faq{$i} ", 30), range(1, 5))));

    ProcessDocument::dispatchSync($document);

    expect(array_map('count', $this->ai->embeddingBatches()))->toBe([2, 2, 1]);
});

it('keeps page numbers from PDFs', function () {
    $document = uploadedDocument('fee-policy.pdf', file_get_contents(base_path('tests/Fixtures/documents/fee-policy.pdf')));

    ProcessDocument::dispatchSync($document);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::Ready)
        ->and($document->page_count)->toBe(2);
    $chunk = $document->chunks()->sole();
    expect($chunk->page_number)->toBe(1)
        ->and($chunk->content)->toContain('Initial consultations cost 150 dollars per hour.')
        ->and($chunk->content)->toContain('A retainer of 2000 dollars is required');
});

it('extracts paragraphs, lists and tables from Word documents', function () {
    $word = new PhpWord;
    $section = $word->addSection();
    $section->addTitle('Service Guide', 1);
    $section->addText('We handle family and property law.');
    $section->addListItem('Free first call');
    $table = $section->addTable();
    $table->addRow();
    $table->addCell()->addText('Will drafting');
    $table->addCell()->addText('$450');
    $path = tempnam(sys_get_temp_dir(), 'docx');
    IOFactory::createWriter($word, 'Word2007')->save($path);
    $document = uploadedDocument('service-guide.docx', file_get_contents($path));

    ProcessDocument::dispatchSync($document);

    $content = $document->chunks()->sole()->content;
    expect($content)->toContain('Service Guide')
        ->toContain('We handle family and property law.')
        ->toContain('- Free first call')
        ->toContain('Will drafting | $450');
    expect($document->chunks()->sole()->page_number)->toBeNull();
});

it('imports a web page and uses its title', function () {
    $this->mock(HostResolver::class)->shouldReceive('resolve')->andReturn(['93.184.216.34']);
    Http::fake(['bluepeak-clinic.test/*' => Http::response(
        '<html><head><title>Visiting Hours</title></head><body><main><p>Visitors are welcome from 9am to 8pm.</p></main></body></html>',
        200,
        ['Content-Type' => 'text/html; charset=utf-8'],
    )]);
    $document = Document::factory()->webPage('https://bluepeak-clinic.test/visiting')->queued()->create(['title' => 'bluepeak-clinic.test/visiting']);

    ProcessDocument::dispatchSync($document);

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Ready)
        ->title->toBe('Visiting Hours');
    expect($document->chunks()->sole()->content)->toBe('Visitors are welcome from 9am to 8pm.');
});

it('fails with a clear message when a web page is not HTML', function () {
    $this->mock(HostResolver::class)->shouldReceive('resolve')->andReturn(['93.184.216.34']);
    Http::fake(['*' => Http::response('%PDF', 200, ['Content-Type' => 'application/pdf'])]);
    $document = Document::factory()->webPage('https://example.test/file.pdf')->queued()->create();

    ProcessDocument::dispatchSync($document);

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('That address is not a web page. Upload files like PDFs directly instead.');
});

it('fails documents without any text and does not call the AI', function () {
    $document = uploadedDocument('empty.txt', "   \n\n  ");

    ProcessDocument::dispatchSync($document);

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('We could not find any text in this document.');
    $this->ai->assertNothingSent();
});

it('fails unreadable PDFs with a helpful message', function () {
    $document = uploadedDocument('broken.pdf', 'this is not really a pdf');

    ProcessDocument::dispatchSync($document);

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('We could not read this PDF. It may be encrypted or damaged.');
});

it('rethrows transient AI errors so the queue retries the job', function () {
    $this->ai->failEmbeddingsWith(new AiRateLimitedException('429'));
    $document = uploadedDocument('faq.txt', 'Some content to embed.');

    expect(fn () => (new ProcessDocument($document))->handle(app(IngestDocument::class)))
        ->toThrow(AiRateLimitedException::class);

    expect($document->fresh()->chunks()->count())->toBe(0);
});

it('marks the document failed with the AI message after the final attempt', function () {
    $this->ai->failEmbeddingsWith(new AiRateLimitedException('429'));
    $document = uploadedDocument('faq.txt', 'Some content to embed.');

    $job = new ProcessDocument($document);
    $job->failed(new AiRateLimitedException('429'));

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toBe('The assistant is very busy right now. Please try again in a minute.');
});

it('fails immediately when the demo spend cap is reached', function () {
    config(['demo.enabled' => true, 'demo.limits.daily_spend_cap_usd' => 0.01]);
    AiUsageLog::factory()->costing(0.02)->create();
    $document = uploadedDocument('faq.txt', 'Some content to embed.');

    ProcessDocument::dispatchSync($document);

    expect($document->fresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error_message->toContain('reached its AI usage limit for today');
});

it('replaces old chunks when a document is processed again', function () {
    $document = uploadedDocument('faq.txt', 'Version one of the text.');
    ProcessDocument::dispatchSync($document);
    Storage::disk('local')->put($document->storage_path, 'Version two of the text.');

    ProcessDocument::dispatchSync($document->fresh());

    expect($document->chunks()->sole()->content)->toBe('Version two of the text.');
});

it('runs on the documents queue so chat answers are never stuck behind it', function () {
    Queue::fake();
    $document = Document::factory()->queued()->create();

    ProcessDocument::dispatch($document);

    Queue::assertPushedOn('documents', ProcessDocument::class);
});
