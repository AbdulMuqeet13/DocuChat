import { Link, router } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { ChatIcon } from '@/components/icons';
import { InsightsTabs } from '@/components/insights/insights-tabs';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { Pagination } from '@/components/ui/pagination';
import type { Paginator } from '@/components/ui/pagination';
import { useNavigationPending } from '@/hooks/use-navigation-pending';
import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/workspaces/insights/conversations';
import type { Workspace } from '@/types';

type ConversationRow = {
    id: number;
    title: string | null;
    channel: 'app' | 'widget';
    origin_domain: string | null;
    question_count: number;
    unanswered_count: number;
    disliked_count: number;
    last_message_at: string | null;
};

type Filters = {
    channel: 'app' | 'widget' | null;
    unanswered: boolean;
    disliked: boolean;
};

export default function ConversationLog({
    workspace,
    conversations,
    filters,
}: {
    workspace: Workspace;
    conversations: Paginator<ConversationRow>;
    filters: Filters;
}) {
    const pending = useNavigationPending();

    function applyFilters(changes: Partial<Filters>) {
        const next = { ...filters, ...changes };

        router.get(
            index.url(workspace.id),
            {
                ...(next.channel ? { channel: next.channel } : {}),
                ...(next.unanswered ? { unanswered: 1 } : {}),
                ...(next.disliked ? { disliked: 1 } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    const hasFilters =
        filters.channel !== null || filters.unanswered || filters.disliked;

    return (
        <>
            <AppHead title={`Conversations · ${workspace.name}`} />
            <PageHeader
                title="Insights"
                description="Every conversation from the chat console and your website."
            />
            <InsightsTabs workspaceId={workspace.id} />

            <div className="mb-4 flex flex-wrap items-center gap-3">
                <select
                    value={filters.channel ?? ''}
                    onChange={(event) =>
                        applyFilters({
                            channel:
                                (event.target.value as Filters['channel']) ||
                                null,
                        })
                    }
                    aria-label="Channel"
                    className="h-9 rounded-lg border-0 bg-white px-3 text-sm shadow-sm ring-1 ring-slate-200 focus:ring-2 focus:ring-brand"
                >
                    <option value="">All channels</option>
                    <option value="widget">Website widget</option>
                    <option value="app">Chat console</option>
                </select>
                {(
                    [
                        ['unanswered', 'Has unanswered questions'],
                        ['disliked', 'Has a thumbs down'],
                    ] as const
                ).map(([key, label]) => (
                    <label
                        key={key}
                        className="flex items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-sm text-slate-700 shadow-sm ring-1 ring-slate-200"
                    >
                        <input
                            type="checkbox"
                            checked={filters[key]}
                            onChange={(event) =>
                                applyFilters({ [key]: event.target.checked })
                            }
                            className="size-4 accent-brand"
                        />
                        {label}
                    </label>
                ))}
            </div>

            {conversations.data.length === 0 ? (
                <EmptyState
                    icon={<ChatIcon />}
                    title={
                        hasFilters
                            ? 'No conversations match these filters'
                            : 'No conversations yet'
                    }
                    description={
                        hasFilters
                            ? 'Try removing a filter.'
                            : 'Conversations appear here as people chat with your assistant.'
                    }
                />
            ) : (
                <Card
                    className={cn(
                        'overflow-hidden transition-opacity',
                        pending && 'opacity-60',
                    )}
                >
                    <ul className="divide-y divide-slate-100">
                        {conversations.data.map((conversation) => (
                            <li key={conversation.id}>
                                <Link
                                    href={show([workspace.id, conversation.id])}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-1 px-6 py-4 hover:bg-slate-50"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-slate-900">
                                            {conversation.title ??
                                                'Untitled conversation'}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {conversation.channel === 'widget'
                                                ? `Website${conversation.origin_domain ? ` · ${conversation.origin_domain}` : ''}`
                                                : 'Chat console'}{' '}
                                            · {conversation.question_count}{' '}
                                            {conversation.question_count === 1
                                                ? 'question'
                                                : 'questions'}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {conversation.unanswered_count > 0 && (
                                            <Badge tone="warning">
                                                {conversation.unanswered_count}{' '}
                                                unanswered
                                            </Badge>
                                        )}
                                        {conversation.disliked_count > 0 && (
                                            <Badge tone="danger">
                                                {conversation.disliked_count} 👎
                                            </Badge>
                                        )}
                                        <span className="w-24 text-right text-xs text-slate-400">
                                            {formatRelativeTime(
                                                conversation.last_message_at,
                                            )}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <Pagination paginator={conversations} />
                </Card>
            )}
        </>
    );
}
