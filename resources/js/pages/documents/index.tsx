import { Link, router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AppHead } from '@/components/app-head';
import { DocumentStatusBadge } from '@/components/documents/document-status-badge';
import { FormatIcon } from '@/components/documents/format-icon';
import { UploadDropzone } from '@/components/documents/upload-dropzone';
import { WebPageImportForm } from '@/components/documents/web-page-import-form';
import { DocumentIcon, TrashIcon } from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { Dialog } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { formatBytes, formatNumber, formatRelativeTime } from '@/lib/format';
import { destroy, retry, show } from '@/routes/workspaces/documents';
import type {
    DocumentItem,
    Permission,
    ResourceCollection,
    Workspace,
} from '@/types';

type DocumentsIndexProps = {
    workspace: Workspace;
    documents: ResourceCollection<DocumentItem>;
    createPermission: Permission;
    uploadLimits: { maxFileSizeKb: number; extensions: string[] };
};

function DocumentMeta({ document }: { document: DocumentItem }) {
    const parts = [
        document.source_type === 'url'
            ? document.source_url
            : formatBytes(document.size_bytes),
        document.page_count ? `${document.page_count} pages` : null,
        document.status === 'ready'
            ? `${formatNumber(document.chunk_count)} passages`
            : null,
        `Added ${formatRelativeTime(document.created_at)}`,
    ].filter(Boolean);

    return (
        <p className="truncate text-xs text-slate-500">{parts.join(' · ')}</p>
    );
}

function DocumentRow({
    workspaceId,
    document,
    onDelete,
}: {
    workspaceId: number;
    document: DocumentItem;
    onDelete: (document: DocumentItem) => void;
}) {
    const [retrying, setRetrying] = useState(false);
    const isReady = document.status === 'ready';

    return (
        <li className="flex flex-wrap items-center gap-4 px-6 py-4 sm:flex-nowrap">
            <FormatIcon format={document.format} />
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    {isReady ? (
                        <Link
                            href={show([workspaceId, document.id])}
                            className="truncate text-sm font-medium text-slate-900 hover:text-brand"
                        >
                            {document.title}
                        </Link>
                    ) : (
                        <span className="truncate text-sm font-medium text-slate-900">
                            {document.title}
                        </span>
                    )}
                    {document.is_sample && <Badge tone="info">Sample</Badge>}
                </div>
                <DocumentMeta document={document} />
                {document.status === 'failed' && document.error_message && (
                    <p className="mt-1 text-xs text-red-600">
                        {document.error_message}
                    </p>
                )}
            </div>
            <div className="flex items-center gap-2">
                <DocumentStatusBadge
                    status={document.status}
                    label={document.status_label}
                />
                {document.status === 'failed' && (
                    <Button
                        size="sm"
                        variant="secondary"
                        loading={retrying}
                        onClick={() =>
                            router.post(
                                retry.url([workspaceId, document.id]),
                                {},
                                {
                                    preserveScroll: true,
                                    onStart: () => setRetrying(true),
                                    onFinish: () => setRetrying(false),
                                },
                            )
                        }
                    >
                        Retry
                    </Button>
                )}
                <button
                    type="button"
                    onClick={() => onDelete(document)}
                    aria-label={`Delete ${document.title}`}
                    className="rounded-md p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600"
                >
                    <TrashIcon className="size-4" />
                </button>
            </div>
        </li>
    );
}

export default function DocumentsIndex({
    workspace,
    documents,
    createPermission,
    uploadLimits,
}: DocumentsIndexProps) {
    const [deleting, setDeleting] = useState<DocumentItem | null>(null);
    const [deleteInProgress, setDeleteInProgress] = useState(false);
    const hasPendingDocuments = documents.data.some(
        (document) =>
            document.status === 'queued' || document.status === 'processing',
    );

    const { start, stop } = usePoll(
        2500,
        { only: ['documents'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (hasPendingDocuments) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [hasPendingDocuments, start, stop]);

    function confirmDelete() {
        if (!deleting) {
            return;
        }

        router.delete(destroy.url([workspace.id, deleting.id]), {
            preserveScroll: true,
            onStart: () => setDeleteInProgress(true),
            onFinish: () => {
                setDeleteInProgress(false);
                setDeleting(null);
            },
        });
    }

    return (
        <>
            <AppHead title={`Documents · ${workspace.name}`} />
            <PageHeader
                title="Documents"
                description={`The knowledge ${workspace.assistant_name} answers from. Files are processed in the background.`}
            />

            {!createPermission.allowed && createPermission.message && (
                <Alert tone="info" className="mb-6">
                    {createPermission.message}
                </Alert>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="grid content-start gap-6 lg:col-span-1">
                    <Card>
                        <CardHeader
                            title="Upload files"
                            description="PDF, Word, text or Markdown."
                        />
                        <div className="p-6">
                            <UploadDropzone
                                workspaceId={workspace.id}
                                extensions={uploadLimits.extensions}
                                maxFileSizeKb={uploadLimits.maxFileSizeKb}
                                disabled={!createPermission.allowed}
                            />
                        </div>
                    </Card>
                    <Card>
                        <CardHeader
                            title="Import a web page"
                            description="Add an FAQ, pricing or policy page from a website."
                        />
                        <div className="p-6">
                            <WebPageImportForm
                                workspaceId={workspace.id}
                                disabled={!createPermission.allowed}
                            />
                        </div>
                    </Card>
                </div>

                <div className="lg:col-span-2">
                    {documents.data.length === 0 ? (
                        <EmptyState
                            icon={<DocumentIcon />}
                            title="No documents yet"
                            description="Upload a service guide, FAQ or policy. Once processed, the assistant can answer questions about it with citations."
                        />
                    ) : (
                        <Card>
                            <CardHeader
                                title={`${documents.data.length} ${documents.data.length === 1 ? 'document' : 'documents'}`}
                                description={
                                    hasPendingDocuments
                                        ? 'Processing… this list updates automatically.'
                                        : 'All documents are processed.'
                                }
                            />
                            <ul className="divide-y divide-slate-100">
                                {documents.data.map((document) => (
                                    <DocumentRow
                                        key={document.id}
                                        workspaceId={workspace.id}
                                        document={document}
                                        onDelete={setDeleting}
                                    />
                                ))}
                            </ul>
                        </Card>
                    )}
                </div>
            </div>

            <Dialog
                open={deleting !== null}
                onClose={() => setDeleting(null)}
                title={`Delete “${deleting?.title ?? ''}”?`}
                description="The assistant will no longer use this document. Past answers keep their text, but their citations to it will stop working."
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setDeleting(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="danger"
                            loading={deleteInProgress}
                            onClick={confirmDelete}
                        >
                            Delete document
                        </Button>
                    </>
                }
            />
        </>
    );
}
