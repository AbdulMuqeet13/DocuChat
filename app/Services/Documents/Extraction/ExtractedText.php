<?php

namespace App\Services\Documents\Extraction;

final readonly class ExtractedText
{
    /**
     * @param  list<ExtractedPage>  $pages
     */
    public function __construct(
        public array $pages,
        public ?string $title = null,
        public ?int $pageCount = null,
    ) {}

    public function characterCount(): int
    {
        return array_sum(array_map(fn (ExtractedPage $page): int => mb_strlen($page->text), $this->pages));
    }

    public function isEmpty(): bool
    {
        return $this->characterCount() === 0;
    }
}
