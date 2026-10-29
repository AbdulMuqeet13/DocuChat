import type { ReactNode } from 'react';
import { AlertIcon, CheckCircleIcon } from '@/components/icons';
import { cn } from '@/lib/utils';

type Tone = 'info' | 'warning' | 'danger' | 'success';

const tones: Record<Tone, string> = {
    info: 'bg-sky-50 text-sky-800 ring-sky-200',
    warning: 'bg-amber-50 text-amber-900 ring-amber-200',
    danger: 'bg-red-50 text-red-800 ring-red-200',
    success: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
};

export function Alert({
    tone = 'info',
    title,
    children,
    action,
    className,
}: {
    tone?: Tone;
    title?: string;
    children?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    const Icon = tone === 'success' ? CheckCircleIcon : AlertIcon;

    return (
        <div
            role={tone === 'danger' ? 'alert' : 'status'}
            className={cn(
                'flex gap-3 rounded-lg p-4 text-sm ring-1 ring-inset',
                tones[tone],
                className,
            )}
        >
            <Icon className="mt-0.5 size-5 shrink-0" />
            <div className="min-w-0 flex-1">
                {title && <p className="font-medium">{title}</p>}
                {children && (
                    <div className={cn(title && 'mt-1', 'opacity-90')}>
                        {children}
                    </div>
                )}
            </div>
            {action && <div className="shrink-0">{action}</div>}
        </div>
    );
}
