<?php

namespace App\Services\Documents\Extraction;

/**
 * Normalizes extracted text so chunks are compact and embeddings are not wasted on noise.
 */
class TextCleaner
{
    public function clean(string $text): string
    {
        $text = $this->toUtf8($text);

        // Unify line endings and remove control characters except tabs and newlines.
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = (string) preg_replace('/[^\P{C}\n\t]/u', '', $text);

        // Normalize exotic spaces and soft hyphens.
        $text = (string) preg_replace('/[\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}]/u', ' ', $text);
        $text = str_replace("\u{00AD}", '', $text);

        // Re-join words hyphenated across line breaks ("infor-\nmation" -> "information").
        $text = (string) preg_replace('/(\p{Ll})-\n(\p{Ll})/u', '$1$2', $text);

        // Collapse runs of spaces/tabs and trim each line.
        $text = (string) preg_replace('/[ \t]+/', ' ', $text);
        $text = (string) preg_replace('/ *\n */', "\n", $text);

        // At most one blank line between paragraphs.
        $text = (string) preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    private function toUtf8(string $text): string
    {
        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $encoding = mb_detect_encoding($text, ['UTF-8', 'Windows-1252', 'ISO-8859-1'], true) ?: 'Windows-1252';

        return (string) mb_convert_encoding($text, 'UTF-8', $encoding);
    }
}
