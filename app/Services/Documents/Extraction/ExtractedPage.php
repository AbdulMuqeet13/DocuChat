<?php

namespace App\Services\Documents\Extraction;

final readonly class ExtractedPage
{
    /**
     * @param  int|null  $number  1-based page number, or null when the format has no reliable pages.
     */
    public function __construct(
        public ?int $number,
        public string $text,
    ) {}
}
