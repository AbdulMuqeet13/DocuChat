import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type EmptyStateProps = {
    icon: ReactNode;
    title: string;
    description: ReactNode;
    action?: ReactNode;
    className?: string;
};

export function EmptyState({
    icon,
    title,
    description,
    action,
    className,
}: EmptyStateProps) {
    return (
        <div
            className={cn(
                'flex flex-col items-center rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center',
                className,
            )}
        >
            <div className="flex size-12 items-center justify-center rounded-full bg-brand-soft text-brand">
                {icon}
            </div>
            <h3 className="mt-4 text-base font-semibold text-slate-900">
                {title}
            </h3>
            <p className="mt-1 max-w-sm text-sm text-slate-500">
                {description}
            </p>
            {action && <div className="mt-6">{action}</div>}
        </div>
    );
}
