import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type FieldProps = {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: ReactNode;
    className?: string;
    children: ReactNode;
};

export function Field({
    label,
    htmlFor,
    error,
    hint,
    className,
    children,
}: FieldProps) {
    return (
        <div className={cn('grid gap-1.5', className)}>
            <label
                htmlFor={htmlFor}
                className="text-sm font-medium text-slate-700"
            >
                {label}
            </label>
            {children}
            {error ? (
                <p className="text-sm text-red-600" role="alert">
                    {error}
                </p>
            ) : (
                hint && <p className="text-sm text-slate-500">{hint}</p>
            )}
        </div>
    );
}
