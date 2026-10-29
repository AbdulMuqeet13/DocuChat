import type { ReactNode } from 'react';

export function PageHeader({
    title,
    description,
    actions,
    eyebrow,
}: {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    eyebrow?: ReactNode;
}) {
    return (
        <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                {eyebrow && <div className="mb-2">{eyebrow}</div>}
                <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 max-w-2xl text-sm text-slate-500">
                        {description}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-3">
                    {actions}
                </div>
            )}
        </div>
    );
}
