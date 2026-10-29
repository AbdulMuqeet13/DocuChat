import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { DragEvent } from 'react';
import {
    AlertIcon,
    CheckCircleIcon,
    CloseIcon,
    UploadIcon,
} from '@/components/icons';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { store } from '@/routes/workspaces/documents';

type UploadState = {
    id: string;
    name: string;
    progress: number;
    status: 'waiting' | 'uploading' | 'done' | 'error';
    error?: string;
};

type UploadDropzoneProps = {
    workspaceId: number;
    extensions: string[];
    maxFileSizeKb: number;
    disabled?: boolean;
};

function uploadOne(
    workspaceId: number,
    file: File,
    onProgress: (percentage: number) => void,
): Promise<string | null> {
    return new Promise((resolve) => {
        router.post(
            store.url(workspaceId),
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onProgress: (progress) => onProgress(progress?.percentage ?? 0),
                onSuccess: () => resolve(null),
                onError: (errors) =>
                    resolve(errors.file ?? 'Upload failed. Please try again.'),
                onHttpException: () => {
                    resolve('Upload failed. Please try again.');

                    return false;
                },
                onNetworkError: () => {
                    resolve('Network error. Check your connection.');

                    return false;
                },
            },
        );
    });
}

export function UploadDropzone({
    workspaceId,
    extensions,
    maxFileSizeKb,
    disabled = false,
}: UploadDropzoneProps) {
    const inputRef = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const [uploads, setUploads] = useState<UploadState[]>([]);
    const maxMb = Math.round((maxFileSizeKb / 1024) * 10) / 10;

    function update(id: string, changes: Partial<UploadState>) {
        setUploads((current) =>
            current.map((upload) =>
                upload.id === id ? { ...upload, ...changes } : upload,
            ),
        );
    }

    async function handleFiles(fileList: FileList | null) {
        if (!fileList || disabled) {
            return;
        }

        const files = Array.from(fileList);
        const queued = files.map((file) => ({
            id: `${file.name}-${file.size}-${Math.random()}`,
            name: file.name,
            progress: 0,
            status: 'waiting' as const,
        }));
        setUploads((current) => [...queued, ...current]);

        // Upload one at a time so progress is clear and server limits apply in order.
        for (const [index, file] of files.entries()) {
            const { id } = queued[index];
            const extension = file.name.split('.').pop()?.toLowerCase() ?? '';

            if (!extensions.includes(extension)) {
                update(id, {
                    status: 'error',
                    error: `Unsupported file type. Use ${extensions.join(', ').toUpperCase()}.`,
                });
                continue;
            }

            if (file.size > maxFileSizeKb * 1024) {
                update(id, {
                    status: 'error',
                    error: `Too large. The limit is ${maxMb} MB.`,
                });
                continue;
            }

            update(id, { status: 'uploading' });
            const error = await uploadOne(workspaceId, file, (progress) =>
                update(id, { progress }),
            );
            update(id, {
                status: error ? 'error' : 'done',
                error: error ?? undefined,
                progress: 100,
            });
        }

        if (inputRef.current) {
            inputRef.current.value = '';
        }
    }

    function onDrop(event: DragEvent) {
        event.preventDefault();
        setDragging(false);
        void handleFiles(event.dataTransfer.files);
    }

    return (
        <div className="grid gap-3">
            <label
                onDragOver={(event) => {
                    event.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
                className={cn(
                    'flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-6 py-10 text-center transition',
                    dragging
                        ? 'border-brand bg-brand-soft'
                        : 'border-slate-300 bg-white hover:border-brand/60 hover:bg-slate-50',
                    disabled && 'pointer-events-none opacity-50',
                )}
            >
                <span className="flex size-12 items-center justify-center rounded-full bg-brand-soft text-brand">
                    <UploadIcon />
                </span>
                <span className="mt-4 text-sm font-medium text-slate-900">
                    Drop files here or{' '}
                    <span className="text-brand">browse</span>
                </span>
                <span className="mt-1 text-xs text-slate-500">
                    {extensions.map((ext) => ext.toUpperCase()).join(', ')} up
                    to {maxMb} MB each
                </span>
                <input
                    ref={inputRef}
                    type="file"
                    multiple
                    accept={extensions.map((ext) => `.${ext}`).join(',')}
                    className="sr-only"
                    disabled={disabled}
                    onChange={(event) => void handleFiles(event.target.files)}
                />
            </label>

            {uploads.length > 0 && (
                <ul className="grid gap-2">
                    {uploads.map((upload) => (
                        <li
                            key={upload.id}
                            className="flex items-center gap-3 rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-200"
                        >
                            {upload.status === 'done' && (
                                <CheckCircleIcon className="size-5 text-emerald-500" />
                            )}
                            {upload.status === 'error' && (
                                <AlertIcon className="size-5 text-red-500" />
                            )}
                            {(upload.status === 'uploading' ||
                                upload.status === 'waiting') && (
                                <Spinner className="size-5 text-brand" />
                            )}
                            <div className="min-w-0 flex-1">
                                <p className="truncate font-medium text-slate-800">
                                    {upload.name}
                                </p>
                                {upload.status === 'error' ? (
                                    <p className="text-xs text-red-600">
                                        {upload.error}
                                    </p>
                                ) : upload.status === 'uploading' ? (
                                    <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            className="h-full rounded-full bg-brand transition-all"
                                            style={{
                                                width: `${upload.progress}%`,
                                            }}
                                        />
                                    </div>
                                ) : (
                                    <p className="text-xs text-slate-500">
                                        {upload.status === 'done'
                                            ? 'Uploaded — processing in the background'
                                            : 'Waiting…'}
                                    </p>
                                )}
                            </div>
                            {(upload.status === 'done' ||
                                upload.status === 'error') && (
                                <button
                                    type="button"
                                    aria-label="Dismiss"
                                    onClick={() =>
                                        setUploads((current) =>
                                            current.filter(
                                                (item) => item.id !== upload.id,
                                            ),
                                        )
                                    }
                                    className="text-slate-400 hover:text-slate-600"
                                >
                                    <CloseIcon className="size-4" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
