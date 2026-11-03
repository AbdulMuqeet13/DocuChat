<?php

namespace App\Actions\Demo;

use App\Models\Conversation;
use App\Models\Document;
use App\Models\Message;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies a sample workspace (documents, files, passages with their embeddings,
 * suggested questions and conversation history) to another user. No AI calls.
 */
class CloneWorkspace
{
    public function handle(Workspace $template, User $owner): Workspace
    {
        $files = Storage::disk(Document::DISK);
        $copiedFiles = [];

        try {
            return DB::transaction(function () use ($template, $owner, $files, &$copiedFiles): Workspace {
                $workspace = $template->replicate(['public_key', 'logo_path']);
                $workspace->owner_id = $owner->id;
                $workspace->public_key = Workspace::generatePublicKey();
                $workspace->save();

                foreach ($template->starterQuestions as $question) {
                    $workspace->starterQuestions()->create($question->only(['question', 'position']));
                }

                $documentIds = [];
                $chunkIds = [];

                foreach ($template->documents()->with('chunks')->get() as $document) {
                    $copy = $document->replicate(['storage_path']);
                    $copy->workspace_id = $workspace->id;

                    if ($document->storage_path !== null && $files->exists($document->storage_path)) {
                        $copy->storage_path = "documents/{$workspace->id}/".Str::uuid().'.'.pathinfo($document->storage_path, PATHINFO_EXTENSION);
                        $files->copy($document->storage_path, $copy->storage_path);
                        $copiedFiles[] = $copy->storage_path;
                    }

                    $copy->save();
                    $documentIds[$document->id] = $copy->id;

                    foreach ($document->chunks as $chunk) {
                        $chunkCopy = $chunk->replicate();
                        $chunkCopy->document_id = $copy->id;
                        $chunkCopy->workspace_id = $workspace->id;
                        $chunkCopy->created_at = $chunk->created_at;
                        $chunkCopy->save();
                        $chunkIds[$chunk->id] = $chunkCopy->id;
                    }
                }

                foreach ($template->conversations()->with('messages')->get() as $conversation) {
                    $this->cloneConversation($conversation, $workspace, $documentIds, $chunkIds);
                }

                return $workspace;
            });
        } catch (Throwable $exception) {
            $files->delete($copiedFiles);

            throw $exception;
        }
    }

    /**
     * @param  array<int, int>  $documentIds
     * @param  array<int, int>  $chunkIds
     */
    private function cloneConversation(Conversation $conversation, Workspace $workspace, array $documentIds, array $chunkIds): void
    {
        $copy = $conversation->replicate();
        $copy->workspace_id = $workspace->id;
        $copy->user_id = null;
        $copy->created_at = $conversation->created_at;
        $copy->save();

        foreach ($conversation->messages as $message) {
            /** @var Message $messageCopy */
            $messageCopy = $message->replicate();
            $messageCopy->conversation_id = $copy->id;
            $messageCopy->workspace_id = $workspace->id;
            $messageCopy->citations = array_values(array_filter(array_map(
                function (array $citation) use ($documentIds, $chunkIds): ?array {
                    if (! isset($documentIds[$citation['document_id']], $chunkIds[$citation['chunk_id']])) {
                        return null;
                    }

                    return [
                        ...$citation,
                        'document_id' => $documentIds[$citation['document_id']],
                        'chunk_id' => $chunkIds[$citation['chunk_id']],
                    ];
                },
                $message->citations ?? [],
            )));
            $messageCopy->created_at = $message->created_at;
            $messageCopy->updated_at = $message->updated_at;
            $messageCopy->save();
        }
    }
}
