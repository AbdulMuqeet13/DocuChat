import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { show, unanswered } from '@/routes/workspaces/insights';
import { index as conversations } from '@/routes/workspaces/insights/conversations';

export function InsightsTabs({ workspaceId }: { workspaceId: number }) {
    const path = usePage().url.split('?')[0];
    const tabs = [
        { label: 'Overview', href: show.url(workspaceId), exact: true },
        { label: 'Conversations', href: conversations.url(workspaceId) },
        { label: 'Unanswered', href: unanswered.url(workspaceId) },
    ];

    return (
        <nav
            className="mb-6 flex gap-1 border-b border-slate-200"
            aria-label="Insights"
        >
            {tabs.map((tab) => {
                const active = tab.exact
                    ? path === tab.href
                    : path.startsWith(tab.href);

                return (
                    <Link
                        key={tab.href}
                        href={tab.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-sm font-medium transition',
                            active
                                ? 'border-brand text-slate-900'
                                : 'border-transparent text-slate-500 hover:text-slate-800',
                        )}
                    >
                        {tab.label}
                    </Link>
                );
            })}
        </nav>
    );
}
