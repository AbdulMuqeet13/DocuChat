import { Link } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { CheckCircleIcon } from '@/components/icons';
import { InsightsTabs } from '@/components/insights/insights-tabs';
import { PeriodFilter } from '@/components/insights/period-filter';
import { PageHeader } from '@/components/page-header';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { formatRelativeTime } from '@/lib/format';
import { index as documentsIndex } from '@/routes/workspaces/documents';
import { unanswered } from '@/routes/workspaces/insights';
import { show } from '@/routes/workspaces/insights/conversations';
import type { Workspace } from '@/types';

type Item = {
    answer_id: number;
    question: string;
    conversation_id: number;
    channel: 'app' | 'widget';
    asked_at: string | null;
};

export default function UnansweredQuestions({
    workspace,
    days,
    periodOptions,
    questions,
}: {
    workspace: Workspace;
    days: number;
    periodOptions: number[];
    questions: Item[];
}) {
    return (
        <>
            <AppHead title={`Unanswered questions · ${workspace.name}`} />
            <PageHeader
                title="Insights"
                description="Questions the assistant could not answer from your documents."
            />
            <InsightsTabs workspaceId={workspace.id} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <PeriodFilter
                    days={days}
                    options={periodOptions}
                    baseUrl={unanswered.url(workspace.id)}
                />
                <ButtonLink
                    href={documentsIndex(workspace.id)}
                    variant="secondary"
                >
                    Add a document
                </ButtonLink>
            </div>

            {questions.length === 0 ? (
                <EmptyState
                    icon={<CheckCircleIcon />}
                    title="Nothing unanswered"
                    description={`Every question in the last ${days} days was answered from your documents.`}
                />
            ) : (
                <>
                    <Alert tone="info" className="mb-4">
                        These are the questions your customers ask that your
                        documents don't cover yet. Adding a page or FAQ entry
                        for them turns missed questions into answers.
                    </Alert>
                    <Card className="overflow-hidden">
                        <ul className="divide-y divide-slate-100">
                            {questions.map((item) => (
                                <li key={item.answer_id}>
                                    <Link
                                        href={show([
                                            workspace.id,
                                            item.conversation_id,
                                        ])}
                                        className="flex flex-wrap items-center gap-x-4 gap-y-1 px-6 py-4 hover:bg-slate-50"
                                    >
                                        <span className="min-w-0 flex-1 text-sm text-slate-900">
                                            {item.question}
                                        </span>
                                        <Badge
                                            tone={
                                                item.channel === 'widget'
                                                    ? 'brand'
                                                    : 'neutral'
                                            }
                                        >
                                            {item.channel === 'widget'
                                                ? 'Website'
                                                : 'Console'}
                                        </Badge>
                                        <span className="w-24 text-right text-xs text-slate-400">
                                            {formatRelativeTime(item.asked_at)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Card>
                </>
            )}
        </>
    );
}
