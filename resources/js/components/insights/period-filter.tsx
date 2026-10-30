import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export function PeriodFilter({
    days,
    options,
    baseUrl,
}: {
    days: number;
    options: number[];
    baseUrl: string;
}) {
    return (
        <div
            role="radiogroup"
            aria-label="Time range"
            className="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-200"
        >
            {options.map((option) => (
                <Link
                    key={option}
                    href={`${baseUrl}?days=${option}`}
                    preserveScroll
                    preserveState
                    role="radio"
                    aria-checked={option === days}
                    className={cn(
                        'rounded-md px-3 py-1.5 text-sm font-medium transition',
                        option === days
                            ? 'bg-brand-soft text-brand-strong'
                            : 'text-slate-600 hover:text-slate-900',
                    )}
                >
                    Last {option} days
                </Link>
            ))}
        </div>
    );
}
