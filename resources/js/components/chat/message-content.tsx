import { Fragment } from 'react';
import type { ReactNode } from 'react';
import type { Citation } from '@/types';

type MessageContentProps = {
    content: string;
    citations?: Citation[];
    onCitationClick?: (citation: Citation) => void;
};

/**
 * Renders the small subset of Markdown answers use (paragraphs, lists, bold)
 * and turns [n] markers into clickable source chips. No HTML is ever injected.
 */
export function MessageContent({
    content,
    citations = [],
    onCitationClick,
}: MessageContentProps) {
    const byMarker = new Map(
        citations.map((citation) => [citation.marker, citation]),
    );

    function inline(text: string): ReactNode[] {
        return text
            .split(/(\*\*[^*]+\*\*|\[\d{1,2}\])/g)
            .filter(Boolean)
            .map((part, index) => {
                if (part.startsWith('**') && part.endsWith('**')) {
                    return (
                        <strong key={index} className="font-semibold">
                            {part.slice(2, -2)}
                        </strong>
                    );
                }

                const marker = part.match(/^\[(\d{1,2})\]$/);

                if (marker) {
                    const citation = byMarker.get(Number(marker[1]));

                    return citation ? (
                        <button
                            key={index}
                            type="button"
                            onClick={() => onCitationClick?.(citation)}
                            title={`${citation.document_title}${citation.page_number ? `, page ${citation.page_number}` : ''}`}
                            className="mx-0.5 inline-flex h-4.5 min-w-4.5 -translate-y-0.5 items-center justify-center rounded bg-brand-soft px-1 align-middle text-[10px] font-semibold text-brand-strong hover:bg-brand hover:text-brand-foreground"
                        >
                            {marker[1]}
                        </button>
                    ) : null;
                }

                return <Fragment key={index}>{part}</Fragment>;
            });
    }

    const blocks = content.split(/\n\s*\n/).filter((block) => block.trim());

    return (
        <div className="grid gap-2.5 text-sm leading-relaxed">
            {blocks.map((block, blockIndex) => {
                const lines = block.split('\n').filter((line) => line.trim());

                if (lines.every((line) => /^\s*[-*•]\s+/.test(line))) {
                    return (
                        <ul
                            key={blockIndex}
                            className="grid list-disc gap-1 pl-5"
                        >
                            {lines.map((line, lineIndex) => (
                                <li key={lineIndex}>
                                    {inline(line.replace(/^\s*[-*•]\s+/, ''))}
                                </li>
                            ))}
                        </ul>
                    );
                }

                if (lines.every((line) => /^\s*\d+[.)]\s+/.test(line))) {
                    return (
                        <ol
                            key={blockIndex}
                            className="grid list-decimal gap-1 pl-5"
                        >
                            {lines.map((line, lineIndex) => (
                                <li key={lineIndex}>
                                    {inline(line.replace(/^\s*\d+[.)]\s+/, ''))}
                                </li>
                            ))}
                        </ol>
                    );
                }

                return (
                    <p key={blockIndex} className="whitespace-pre-line">
                        {inline(block.replace(/^#{1,6}\s+/gm, ''))}
                    </p>
                );
            })}
        </div>
    );
}
