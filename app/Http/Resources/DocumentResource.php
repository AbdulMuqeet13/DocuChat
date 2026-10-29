<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Document
 */
class DocumentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'source_type' => $this->source_type->value,
            'source_url' => $this->source_url,
            'original_filename' => $this->original_filename,
            'format' => $this->format(),
            'size_bytes' => $this->size_bytes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'error_message' => $this->error_message,
            'page_count' => $this->page_count,
            'chunk_count' => $this->chunk_count,
            'character_count' => $this->character_count,
            'is_sample' => $this->is_sample,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
