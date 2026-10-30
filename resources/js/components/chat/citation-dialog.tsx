import { Button, ButtonLink } from '@/components/ui/button';
import { Dialog } from '@/components/ui/dialog';
import { show } from '@/routes/workspaces/documents';
import type { Citation } from '@/types';

export function CitationDialog({
    workspaceId,
    citation,
    onClose,
}: {
    workspaceId: number;
    citation: Citation | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={citation !== null}
            onClose={onClose}
            title={citation?.document_title ?? ''}
            description={
                citation?.page_number
                    ? `Source passage · page ${citation.page_number}`
                    : 'Source passage'
            }
            footer={
                citation && (
                    <>
                        <Button variant="secondary" onClick={onClose}>
                            Close
                        </Button>
                        <ButtonLink
                            href={`${show.url([workspaceId, citation.document_id])}#chunk-${citation.chunk_id}`}
                            onClick={onClose}
                        >
                            Open in document
                        </ButtonLink>
                    </>
                )
            }
        >
            <blockquote className="max-h-80 overflow-y-auto rounded-lg border-l-4 border-brand bg-slate-50 p-4 text-sm leading-relaxed whitespace-pre-line text-slate-700">
                {citation?.excerpt}
            </blockquote>
        </Dialog>
    );
}

export function CitationList({
    citations,
    onOpen,
}: {
    citations: Citation[];
    onOpen: (citation: Citation) => void;
}) {
    if (citations.length === 0) {
        return null;
    }

    return (
        <div className="mt-3 border-t border-slate-100 pt-3">
            <p className="mb-2 text-xs font-medium text-slate-500">Sources</p>
            <ul className="flex flex-wrap gap-2">
                {citations.map((citation) => (
                    <li key={citation.marker}>
                        <button
                            type="button"
                            onClick={() => onOpen(citation)}
                            className="inline-flex max-w-xs items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700 transition hover:bg-brand-soft hover:text-brand-strong"
                        >
                            <span className="font-semibold">
                                [{citation.marker}]
                            </span>
                            <span className="truncate">
                                {citation.document_title}
                            </span>
                            {citation.page_number && (
                                <span className="shrink-0 text-slate-500">
                                    p. {citation.page_number}
                                </span>
                            )}
                        </button>
                    </li>
                ))}
            </ul>
        </div>
    );
}
