import { InfiniteScroll } from '@inertiajs/react';
import { useEffect } from 'react';
import { AppHead } from '@/components/app-head';
import { DocumentStatusBadge } from '@/components/documents/document-status-badge';
import { FormatIcon } from '@/components/documents/format-icon';
import { PageHeader } from '@/components/page-header';
import { ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes, formatNumber, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/workspaces/documents';
import type {
    DocumentChunkItem,
    DocumentItem,
    ResourceCollection,
    Workspace,
} from '@/types';

type ShowDocumentProps = {
    workspace: Workspace;
    document: DocumentItem;
    chunks: ResourceCollection<DocumentChunkItem>;
};

export default function ShowDocument({
    workspace,
    document,
    chunks,
}: ShowDocumentProps) {
    const highlightedChunk =
        typeof window === 'undefined'
            ? null
            : window.location.hash.replace('#chunk-', '');

    useEffect(() => {
        if (highlightedChunk) {
            window.document
                .getElementById(`chunk-${highlightedChunk}`)
                ?.scrollIntoView({ block: 'center' });
        }
    }, [highlightedChunk]);

    const facts = [
        {
            label: 'Source',
            value:
                document.source_type === 'url' ? (
                    <a
                        href={document.source_url ?? '#'}
                        target="_blank"
                        rel="noreferrer noopener"
                        className="break-all text-brand hover:underline"
                    >
                        {document.source_url}
                    </a>
                ) : (
                    document.original_filename
                ),
        },
        {
            label: 'Size',
            value:
                document.source_type === 'url'
                    ? `${formatNumber(document.character_count)} characters`
                    : formatBytes(document.size_bytes),
        },
        { label: 'Pages', value: document.page_count ?? '—' },
        { label: 'Passages', value: formatNumber(document.chunk_count) },
        {
            label: 'Processed',
            value: formatRelativeTime(document.processed_at),
        },
    ];

    return (
        <>
            <AppHead title={document.title} />
            <PageHeader
                eyebrow={
                    <ButtonLink
                        href={index(workspace.id)}
                        variant="ghost"
                        size="sm"
                        className="-ml-3"
                    >
                        ← All documents
                    </ButtonLink>
                }
                title={document.title}
                actions={
                    <DocumentStatusBadge
                        status={document.status}
                        label={document.status_label}
                    />
                }
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="h-fit p-6">
                    <div className="mb-5 flex items-center gap-3">
                        <FormatIcon format={document.format} />
                        <p className="text-sm text-slate-600">
                            The assistant searches these passages to answer
                            questions and cites them in its answers.
                        </p>
                    </div>
                    <dl className="grid gap-3 text-sm">
                        {facts.map((fact) => (
                            <div
                                key={fact.label}
                                className="flex justify-between gap-4"
                            >
                                <dt className="text-slate-500">{fact.label}</dt>
                                <dd className="min-w-0 text-right font-medium text-slate-900">
                                    {fact.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </Card>

                <div className="lg:col-span-2">
                    <InfiniteScroll
                        data="chunks"
                        className="grid gap-4"
                        loading={() => (
                            <div className="flex justify-center py-6 text-brand">
                                <Spinner />
                            </div>
                        )}
                    >
                        {chunks.data.map((chunk) => (
                            <Card
                                key={chunk.id}
                                id={`chunk-${chunk.id}`}
                                className={cn(
                                    'scroll-mt-24 p-5',
                                    highlightedChunk === String(chunk.id) &&
                                        'ring-2 ring-brand',
                                )}
                            >
                                <div className="mb-3 flex items-center gap-2 text-xs font-medium text-slate-500">
                                    <span>Passage {chunk.chunk_index + 1}</span>
                                    {chunk.page_number && (
                                        <span>· Page {chunk.page_number}</span>
                                    )}
                                    <span className="ml-auto">
                                        ~{formatNumber(chunk.token_count)}{' '}
                                        tokens
                                    </span>
                                </div>
                                <p className="text-sm leading-relaxed whitespace-pre-line text-slate-700">
                                    {chunk.content}
                                </p>
                            </Card>
                        ))}
                    </InfiniteScroll>
                </div>
            </div>
        </>
    );
}
