import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type Paginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export function Pagination({ paginator }: { paginator: Paginator<unknown> }) {
    if (paginator.last_page <= 1) {
        return null;
    }

    const linkClass = (enabled: boolean) =>
        cn(
            'rounded-lg px-3 py-1.5 text-sm font-medium ring-1 ring-slate-200',
            enabled
                ? 'bg-white text-slate-700 hover:bg-slate-50'
                : 'pointer-events-none text-slate-300',
        );

    return (
        <nav
            className="flex items-center justify-between px-6 py-4"
            aria-label="Pagination"
        >
            <p className="text-sm text-slate-500">
                Page {paginator.current_page} of {paginator.last_page} ·{' '}
                {paginator.total} total
            </p>
            <div className="flex gap-2">
                <Link
                    href={paginator.prev_page_url ?? '#'}
                    preserveScroll
                    className={linkClass(paginator.prev_page_url !== null)}
                >
                    Previous
                </Link>
                <Link
                    href={paginator.next_page_url ?? '#'}
                    preserveScroll
                    className={linkClass(paginator.next_page_url !== null)}
                >
                    Next
                </Link>
            </div>
        </nav>
    );
}
