<?php

namespace App\Actions\Demo;

use App\Actions\Documents\IngestDocument;
use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\ConversationChannel;
use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiException;
use App\Services\Demo\EmbeddingFixture;
use App\Services\Demo\FixtureEmbeddingClient;
use App\Services\Documents\DocumentProcessingException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Creates the fictional sample workspaces (documents, suggested questions and a
 * history of realistic conversations) from database/seeders/data. Embeddings
 * come from the cached fixture, so this costs nothing after the first run.
 */
class SeedSampleWorkspaces
{
    public const array SAMPLES = ['northwind-legal', 'bluepeak-clinic'];

    public function __construct(
        private CreateWorkspace $createWorkspace,
        private IngestDocument $ingest,
        private AiManager $ai,
    ) {}

    /**
     * @return list<Workspace>
     */
    public function handle(User $owner): array
    {
        $fixture = EmbeddingFixture::default();
        $embedder = new FixtureEmbeddingClient($this->ai->embeddings(), $fixture);
        $workspaces = [];

        foreach (self::SAMPLES as $sample) {
            $workspaces[] = $this->seed($owner, $sample, $embedder);
        }

        $fixture->save();

        return $workspaces;
    }

    private function seed(User $owner, string $sample, FixtureEmbeddingClient $embedder): Workspace
    {
        /** @var array{workspace: array{name: string, brand_color: string, assistant_name: string, welcome_message: string}, starter_questions: list<string>, documents: array<string, string>, conversations: list<array<string, mixed>>} $definition */
        $definition = require $this->path($sample, 'workspace.php');

        $workspace = $this->createWorkspace->handle($owner, $definition['workspace']['name'], $definition['workspace']['brand_color']);
        $workspace->update([
            'assistant_name' => $definition['workspace']['assistant_name'],
            'welcome_message' => $definition['workspace']['welcome_message'],
            'is_sample' => true,
        ]);

        foreach ($definition['starter_questions'] as $position => $question) {
            $workspace->starterQuestions()->create(['question' => $question, 'position' => $position]);
        }

        $documents = [];

        foreach ($definition['documents'] as $file => $title) {
            $documents[$file] = $this->addDocument($workspace, $sample, $file, $title, $embedder);
        }

        // Unguarded so the sample history keeps its back-dated timestamps.
        Model::unguarded(function () use ($definition, $workspace, $documents): void {
            foreach ($definition['conversations'] as $conversation) {
                $this->addConversation($workspace, $conversation, $documents);
            }
        });

        return $workspace;
    }

    private function addDocument(Workspace $workspace, string $sample, string $file, string $title, FixtureEmbeddingClient $embedder): Document
    {
        $source = $this->path($sample, $file);
        $path = "documents/{$workspace->id}/".Str::uuid().'.'.pathinfo($file, PATHINFO_EXTENSION);
        Storage::disk(Document::DISK)->put($path, File::get($source));

        $document = $workspace->documents()->create([
            'source_type' => DocumentSourceType::Upload,
            'title' => $title,
            'original_filename' => $file,
            'storage_path' => $path,
            'mime_type' => str_ends_with($file, '.md') ? 'text/markdown' : 'text/plain',
            'size_bytes' => File::size($source),
            'status' => DocumentStatus::Queued,
            'is_sample' => true,
        ]);

        try {
            $this->ingest->handle($document, $embedder);
        } catch (AiException|DocumentProcessingException $exception) {
            Log::warning("Sample document {$file} could not be indexed: {$exception->getMessage()}");
            $document->update([
                'status' => DocumentStatus::Failed,
                'error_message' => $exception->userMessage(),
            ]);
        }

        return $document;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, Document>  $documents
     */
    private function addConversation(Workspace $workspace, array $definition, array $documents): void
    {
        $startedAt = Carbon::now()->subDays((int) $definition['days_ago'])->setTime(random_int(8, 19), random_int(0, 59));
        $channel = ConversationChannel::from((string) $definition['channel']);
        /** @var list<array<string, mixed>> $exchanges */
        $exchanges = $definition['exchanges'];

        $conversation = $workspace->conversations()->create([
            'channel' => $channel,
            'visitor_id' => $channel === ConversationChannel::Widget ? Str::random(32) : null,
            'origin_domain' => $channel === ConversationChannel::Widget ? 'www.'.Str::slug($workspace->name).'.example' : null,
            'title' => Str::limit((string) $exchanges[0]['q'], 80),
            'created_at' => $startedAt,
            'last_message_at' => $startedAt->copy()->addMinutes(count($exchanges) * 2),
        ]);

        foreach ($exchanges as $index => $exchange) {
            $askedAt = $startedAt->copy()->addMinutes($index * 2);
            $this->addMessages($conversation, $exchange, $documents, $askedAt);
        }
    }

    /**
     * @param  array<string, mixed>  $exchange
     * @param  array<string, Document>  $documents
     */
    private function addMessages(Conversation $conversation, array $exchange, array $documents, Carbon $askedAt): void
    {
        $conversation->messages()->create([
            'workspace_id' => $conversation->workspace_id,
            'role' => MessageRole::User,
            'content' => $exchange['q'],
            'status' => MessageStatus::Complete,
            'topic' => $exchange['topic'] ?? null,
            'created_at' => $askedAt,
            'updated_at' => $askedAt,
        ]);

        $feedback = isset($exchange['feedback']) ? MessageFeedback::from((string) $exchange['feedback']) : null;

        $conversation->messages()->create([
            'workspace_id' => $conversation->workspace_id,
            'role' => MessageRole::Assistant,
            'content' => $exchange['a'],
            'status' => MessageStatus::Complete,
            'is_unanswered' => (bool) ($exchange['unanswered'] ?? false),
            'citations' => $this->citations((array) ($exchange['cites'] ?? []), $documents),
            'feedback' => $feedback,
            'feedback_at' => $feedback ? $askedAt->copy()->addMinute() : null,
            'created_at' => $askedAt->copy()->addSeconds(8),
            'updated_at' => $askedAt->copy()->addSeconds(8),
        ]);
    }

    /**
     * Resolve [file, phrase] pairs to the passage that contains the phrase.
     *
     * @param  array<int, mixed>  $cites
     * @param  array<string, Document>  $documents
     * @return list<array{marker: int, chunk_id: int, document_id: int, document_title: string, page_number: int|null, excerpt: string}>
     */
    private function citations(array $cites, array $documents): array
    {
        $citations = [];

        foreach (array_values($cites) as $index => [$file, $phrase]) {
            $document = $documents[$file] ?? null;
            $chunk = $document?->chunks()->where('content', 'like', '%'.$phrase.'%')->first()
                ?? $document?->chunks()->orderBy('chunk_index')->first();

            if (! $document || ! $chunk instanceof DocumentChunk) {
                continue;
            }

            $citations[] = [
                'marker' => $index + 1,
                'chunk_id' => $chunk->id,
                'document_id' => $document->id,
                'document_title' => $document->title,
                'page_number' => $chunk->page_number,
                'excerpt' => Str::limit($chunk->content, 1200),
            ];
        }

        return $citations;
    }

    private function path(string $sample, string $file): string
    {
        return database_path("seeders/data/{$sample}/{$file}");
    }
}
