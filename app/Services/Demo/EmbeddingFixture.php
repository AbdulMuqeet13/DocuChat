<?php

namespace App\Services\Demo;

use Illuminate\Support\Facades\File;

/**
 * A JSON file of embeddings keyed by model and text hash. It lets the sample
 * documents be re-indexed (seeding, nightly demo reset) without paying for
 * the same embeddings again.
 */
class EmbeddingFixture
{
    /** @var array<string, array<string, list<float>>> */
    private array $vectors;

    private bool $dirty = false;

    public function __construct(private string $path)
    {
        $decoded = File::exists($path) ? json_decode(File::get($path), true) : null;
        $this->vectors = is_array($decoded) ? $decoded : [];
    }

    public static function default(): self
    {
        return new self((string) config('demo.embedding_fixture'));
    }

    /**
     * @return list<float>|null
     */
    public function get(string $model, string $text): ?array
    {
        return $this->vectors[$model][$this->key($text)] ?? null;
    }

    /**
     * @param  list<float>  $vector
     */
    public function put(string $model, string $text, array $vector): void
    {
        $this->vectors[$model][$this->key($text)] = array_map(fn (float $value): float => round($value, 6), $vector);
        $this->dirty = true;
    }

    /**
     * Write new entries back to disk (best effort: a read-only deploy just keeps them in memory).
     */
    public function save(): void
    {
        if (! $this->dirty || ! is_writable(dirname($this->path))) {
            return;
        }

        File::put($this->path, json_encode($this->vectors, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $this->dirty = false;
    }

    private function key(string $text): string
    {
        return sha1($text);
    }
}
