import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Card({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'rounded-xl bg-white shadow-sm ring-1 ring-slate-200',
                className,
            )}
            {...props}
        />
    );
}

type CardHeaderProps = {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
};

export function CardHeader({ title, description, actions }: CardHeaderProps) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 className="text-base font-semibold text-slate-900">
                    {title}
                </h2>
                {description && (
                    <p className="mt-1 text-sm text-slate-500">{description}</p>
                )}
            </div>
            {actions}
        </div>
    );
}
