<?php

namespace App\Services\Documents\Extraction;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Converts a web page to readable text, keeping paragraph and list structure
 * and dropping navigation, scripts and other boilerplate.
 */
class HtmlToText
{
    private const array REMOVED_TAGS = ['script', 'style', 'noscript', 'svg', 'nav', 'footer', 'header', 'form', 'iframe', 'aside', 'template', 'button'];

    private const array BLOCK_TAGS = ['p', 'div', 'section', 'article', 'main', 'li', 'ul', 'ol', 'table', 'tr', 'blockquote', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'dd', 'dt', 'figcaption'];

    public function convert(string $html): ExtractedText
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $title = $this->title($xpath);

        foreach (self::REMOVED_TAGS as $tag) {
            foreach (iterator_to_array($document->getElementsByTagName($tag)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $root = $this->firstElement($xpath, '//main')
            ?? $this->firstElement($xpath, '//article')
            ?? $document->getElementsByTagName('body')->item(0)
            ?? $document;

        $text = $this->textOf($root);

        return new ExtractedText([new ExtractedPage(null, $text)], $title);
    }

    private function textOf(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return (string) preg_replace('/\s+/u', ' ', (string) $node->textContent);
        }

        if (! $node->hasChildNodes()) {
            return $node instanceof DOMElement && $node->tagName === 'br' ? "\n" : '';
        }

        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= $this->textOf($child);
        }

        if (! $node instanceof DOMElement) {
            return $text;
        }

        return match (true) {
            $node->tagName === 'li' => "\n- ".trim($text)."\n",
            in_array($node->tagName, ['td', 'th'], true) => trim($text).' | ',
            in_array($node->tagName, self::BLOCK_TAGS, true) => "\n\n".trim($text)."\n\n",
            default => $text,
        };
    }

    private function title(DOMXPath $xpath): ?string
    {
        foreach (['//meta[@property="og:title"]/@content', '//title', '//h1'] as $query) {
            $nodes = $xpath->query($query);
            $value = $nodes === false ? '' : trim((string) $nodes->item(0)?->nodeValue);

            if ($value !== '') {
                return mb_substr((string) preg_replace('/\s+/u', ' ', $value), 0, 200);
            }
        }

        return null;
    }

    private function firstElement(DOMXPath $xpath, string $query): ?DOMElement
    {
        $node = ($xpath->query($query) ?: null)?->item(0);

        return $node instanceof DOMElement ? $node : null;
    }
}
