<?php

namespace App\Services\Documents\Extraction;

use App\Models\Document;
use App\Services\Documents\DocumentProcessingException;
use App\Services\Documents\Web\SafeUrlFetcher;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\Title;
use PhpOffice\PhpWord\IOFactory;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

/**
 * Pulls raw text (with page numbers where the format has them) out of a document.
 */
class TextExtractor
{
    public function __construct(
        private SafeUrlFetcher $fetcher,
        private HtmlToText $htmlToText,
    ) {}

    /**
     * @throws DocumentProcessingException
     */
    public function extract(Document $document): ExtractedText
    {
        return match ($document->format()) {
            'pdf' => $this->fromPdf($this->localPath($document)),
            'docx' => $this->fromDocx($this->localPath($document)),
            'txt', 'md' => $this->fromPlainText($this->localPath($document)),
            'html' => $this->htmlToText->convert($this->fetcher->fetch((string) $document->source_url)),
            default => throw new DocumentProcessingException('This file type is not supported. Upload a PDF, DOCX, TXT or MD file.'),
        };
    }

    private function fromPdf(string $path): ExtractedText
    {
        try {
            $pdf = (new PdfParser)->parseFile($path);
        } catch (Throwable $exception) {
            throw new DocumentProcessingException(
                'We could not read this PDF. It may be encrypted or damaged.',
                'PDF parse failed: '.$exception->getMessage(),
                $exception,
            );
        }

        $pages = [];

        foreach (array_values($pdf->getPages()) as $index => $page) {
            $pages[] = new ExtractedPage($index + 1, $page->getText());
        }

        $title = $pdf->getDetails()['Title'] ?? null;

        return new ExtractedText($pages, is_string($title) && trim($title) !== '' ? trim($title) : null, count($pages));
    }

    private function fromDocx(string $path): ExtractedText
    {
        try {
            $word = IOFactory::load($path);
        } catch (Throwable $exception) {
            throw new DocumentProcessingException(
                'We could not read this Word document. Save it as .docx and try again.',
                'DOCX parse failed: '.$exception->getMessage(),
                $exception,
            );
        }

        $paragraphs = [];

        foreach ($word->getSections() as $section) {
            $this->collectDocxText($section, $paragraphs);
        }

        $title = $word->getDocInfo()->getTitle();

        // Word files do not store pagination, so pages are left unnumbered.
        return new ExtractedText([new ExtractedPage(null, implode("\n\n", $paragraphs))], $title !== '' ? $title : null);
    }

    /**
     * @param  list<string>  $paragraphs
     */
    private function collectDocxText(AbstractElement $element, array &$paragraphs): void
    {
        if ($element instanceof Table) {
            foreach ($element->getRows() as $row) {
                $cells = [];

                foreach ($row->getCells() as $cell) {
                    $cellText = [];
                    $this->collectDocxText($cell, $cellText);
                    $cells[] = implode(' ', $cellText);
                }

                $paragraphs[] = implode(' | ', $cells);
            }

            return;
        }

        if ($element instanceof Title) {
            $text = $element->getText();
            $paragraphs[] = is_string($text) ? $text : $this->inlineText($text);

            return;
        }

        if ($element instanceof ListItem) {
            $paragraphs[] = '- '.$element->getTextObject()->getText();

            return;
        }

        if ($element instanceof Text) {
            $paragraphs[] = (string) $element->getText();

            return;
        }

        if ($element instanceof AbstractContainer) {
            // A TextRun / ListItemRun is one paragraph; other containers hold paragraphs.
            if (in_array(class_basename($element), ['TextRun', 'ListItemRun'], true)) {
                $prefix = class_basename($element) === 'ListItemRun' ? '- ' : '';
                $paragraphs[] = $prefix.$this->inlineText($element);

                return;
            }

            foreach ($element->getElements() as $child) {
                $this->collectDocxText($child, $paragraphs);
            }
        }
    }

    private function inlineText(AbstractContainer $container): string
    {
        $text = '';

        foreach ($container->getElements() as $child) {
            $text .= match (true) {
                $child instanceof Text => (string) $child->getText(),
                $child instanceof TextBreak => "\n",
                $child instanceof AbstractContainer => $this->inlineText($child),
                default => '',
            };
        }

        return $text;
    }

    private function fromPlainText(string $path): ExtractedText
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new DocumentProcessingException('We could not open this file. Please upload it again.');
        }

        return new ExtractedText([new ExtractedPage(null, $contents)]);
    }

    private function localPath(Document $document): string
    {
        $disk = Storage::disk(Document::DISK);

        if ($document->storage_path === null || ! $disk->exists($document->storage_path)) {
            throw new DocumentProcessingException('The uploaded file is missing. Please upload it again.');
        }

        return $disk->path($document->storage_path);
    }
}
