<?php

namespace App\Models;

use App\Enums\DocumentSourceType;
use App\Enums\DocumentStatus;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workspace_id
 * @property DocumentSourceType $source_type
 * @property string $title
 * @property string|null $source_url
 * @property string|null $original_filename
 * @property string|null $storage_path
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property DocumentStatus $status
 * @property string|null $error_message
 * @property int|null $page_count
 * @property int $chunk_count
 * @property int $character_count
 * @property Carbon|null $processed_at
 * @property bool $is_sample
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'source_type', 'title', 'source_url', 'original_filename', 'storage_path', 'mime_type', 'size_bytes',
    'status', 'error_message', 'page_count', 'chunk_count', 'character_count', 'processed_at', 'is_sample',
])]
#[Hidden(['storage_path'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    public const string DISK = 'local';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'chunk_count' => 0,
        'character_count' => 0,
        'is_sample' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => DocumentSourceType::class,
            'status' => DocumentStatus::class,
            'processed_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return HasMany<DocumentChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunk::class);
    }

    /**
     * @param  Builder<Document>  $query
     */
    protected function scopeReady(Builder $query): void
    {
        $query->where('status', DocumentStatus::Ready);
    }

    /**
     * File extension used to pick a text extractor ("pdf", "docx", "txt", "md", or "html" for web pages).
     */
    public function format(): string
    {
        if ($this->source_type === DocumentSourceType::Url) {
            return 'html';
        }

        return strtolower(pathinfo((string) $this->original_filename, PATHINFO_EXTENSION));
    }
}
