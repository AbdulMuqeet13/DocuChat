<?php

namespace App\Models;

use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $conversation_id
 * @property int $workspace_id
 * @property MessageRole $role
 * @property string $content
 * @property MessageStatus $status
 * @property list<array{marker: int, chunk_id: int, document_id: int, document_title: string, page_number: int|null, excerpt: string}>|null $citations
 * @property bool $is_unanswered
 * @property float|null $top_similarity
 * @property string|null $topic
 * @property MessageFeedback|null $feedback
 * @property Carbon|null $feedback_at
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'workspace_id', 'role', 'content', 'status', 'citations', 'is_unanswered', 'top_similarity',
    'topic', 'feedback', 'feedback_at', 'error_message',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_unanswered' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MessageRole::class,
            'status' => MessageStatus::class,
            'feedback' => MessageFeedback::class,
            'citations' => 'array',
            'is_unanswered' => 'boolean',
            'top_similarity' => 'float',
            'feedback_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
