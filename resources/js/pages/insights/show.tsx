import { Deferred, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { AppHead } from '@/components/app-head';
import { BarList } from '@/components/charts/bar-list';
import { ColumnChart } from '@/components/charts/column-chart';
import { ChatIcon } from '@/components/icons';
import { ChartSkeleton } from '@/components/insights/chart-skeleton';
import { InsightsTabs } from '@/components/insights/insights-tabs';
import { PeriodFilter } from '@/components/insights/period-filter';
import { StatTile } from '@/components/insights/stat-tile';
import { PageHeader } from '@/components/page-header';
import { Button, ButtonLink } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { EmptyState } from '@/components/ui/empty-state';
import { useNavigationPending } from '@/hooks/use-navigation-pending';
import { formatNumber, formatPercent, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as chatIndex } from '@/routes/workspaces/chat';
import {
    show,
    unanswered as unansweredRoute,
} from '@/routes/workspaces/insights';
import { show as conversationShow } from '@/routes/workspaces/insights/conversations';
import { store as labelTopics } from '@/routes/workspaces/insights/topics';
import type { Workspace } from '@/types';

type Summary = {
    questions: number;
    answered_rate: number | null;
    unanswered: number;
    conversations: number;
    widget_share: number | null;
    satisfaction: number | null;
};

type UnansweredItem = {
    answer_id: number;
    question: string;
    conversation_id: number;
    channel: string;
    asked_at: string | null;
};

type NegativeFeedbackItem = {
    answer_id: number;
    question: string;
    answer: string;
    conversation_id: number;
    rated_at: string | null;
};

type InsightsProps = {
    workspace: Workspace;
    days: number;
    periodOptions: number[];
    summary: Summary;
    questionsPerDay?: { date: string; count: number }[];
    topTopics?: { topic: string; count: number }[];
    unlabeledQuestions: number;
    feedback: { up: number; down: number };
    negativeFeedback?: NegativeFeedbackItem[];
    unanswered?: UnansweredItem[];
};

export default function InsightsOverview({
    workspace,
    days,
    periodOptions,
    summary,
    questionsPerDay,
    topTopics,
    unlabeledQuestions,
    feedback,
    negativeFeedback,
    unanswered,
}: InsightsProps) {
    const pending = useNavigationPending();
    const [labeling, setLabeling] = useState(false);
    const rated = feedback.up + feedback.down;

    return (
        <>
            <AppHead title={`Insights · ${workspace.name}`} />
            <PageHeader
                title="Insights"
                description={`What people ask ${workspace.assistant_name}, what it couldn't answer, and how answers are rated.`}
            />
            <InsightsTabs workspaceId={workspace.id} />

            <div className="mb-6">
                <PeriodFilter
                    days={days}
                    options={periodOptions}
                    baseUrl={show.url(workspace.id)}
                />
            </div>

            {summary.questions === 0 ? (
                <EmptyState
                    icon={<ChatIcon />}
                    title="No questions yet in this period"
                    description="Insights appear as soon as people use the chat console or the website widget."
                    action={
                        <ButtonLink href={chatIndex(workspace.id)}>
                            Ask a test question
                        </ButtonLink>
                    }
                />
            ) : (
                <div
                    className={cn(
                        'grid gap-6 transition-opacity',
                        pending && 'opacity-60',
                    )}
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatTile
                            label="Questions asked"
                            value={formatNumber(summary.questions)}
                            hint={`${formatNumber(summary.conversations)} conversations`}
                        />
                        <StatTile
                            label="Answered from documents"
                            value={formatPercent(summary.answered_rate)}
                            hint={`${formatNumber(summary.unanswered)} couldn't be answered`}
                        />
                        <StatTile
                            label="Helpful ratings"
                            value={formatPercent(summary.satisfaction)}
                            hint={
                                rated > 0
                                    ? `${feedback.up} 👍 · ${feedback.down} 👎`
                                    : 'No ratings yet'
                            }
                        />
                        <StatTile
                            label="From the website widget"
                            value={formatPercent(summary.widget_share)}
                            hint="Share of conversations"
                        />
                    </div>

                    <div className="grid gap-6 lg:grid-cols-3">
                        <Card className="lg:col-span-2">
                            <CardHeader
                                title="Questions per day"
                                description={`Last ${days} days, console and widget combined.`}
                            />
                            <div className="p-6">
                                <Deferred
                                    data="questionsPerDay"
                                    fallback={<ChartSkeleton />}
                                >
                                    <ColumnChart
                                        points={(questionsPerDay ?? []).map(
                                            (point) => ({
                                                date: point.date,
                                                value: point.count,
                                            }),
                                        )}
                                        formatValue={(value) =>
                                            formatNumber(Math.round(value))
                                        }
                                        valueLabel="Questions"
                                    />
                                </Deferred>
                            </div>
                        </Card>

                        <Card>
                            <CardHeader
                                title="Most-asked topics"
                                description="Grouped automatically by AI."
                                actions={
                                    unlabeledQuestions > 0 && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            loading={labeling}
                                            onClick={() =>
                                                router.post(
                                                    labelTopics.url(
                                                        workspace.id,
                                                    ),
                                                    {},
                                                    {
                                                        preserveScroll: true,
                                                        onStart: () =>
                                                            setLabeling(true),
                                                        onFinish: () =>
                                                            setLabeling(false),
                                                    },
                                                )
                                            }
                                        >
                                            Group {unlabeledQuestions} new
                                        </Button>
                                    )
                                }
                            />
                            <div className="p-6">
                                <Deferred
                                    data="topTopics"
                                    fallback={<ChartSkeleton rows={5} />}
                                >
                                    {topTopics && topTopics.length > 0 ? (
                                        <BarList
                                            items={topTopics.map((topic) => ({
                                                label: topic.topic,
                                                value: topic.count,
                                            }))}
                                        />
                                    ) : (
                                        <p className="text-sm text-slate-500">
                                            Topics appear after questions are
                                            grouped. This runs automatically
                                            every few minutes.
                                        </p>
                                    )}
                                </Deferred>
                            </div>
                        </Card>
                    </div>

                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader
                                title="Couldn't answer"
                                description="Questions your documents don't cover yet. Each one is a gap worth filling."
                                actions={
                                    <ButtonLink
                                        href={unansweredRoute(workspace.id, {
                                            query: { days },
                                        })}
                                        variant="ghost"
                                        size="sm"
                                    >
                                        View all
                                    </ButtonLink>
                                }
                            />
                            <Deferred
                                data="unanswered"
                                fallback={
                                    <div className="p-6">
                                        <ChartSkeleton rows={3} />
                                    </div>
                                }
                            >
                                {unanswered && unanswered.length > 0 ? (
                                    <ul className="divide-y divide-slate-100">
                                        {unanswered.map((item) => (
                                            <li key={item.answer_id}>
                                                <Link
                                                    href={conversationShow([
                                                        workspace.id,
                                                        item.conversation_id,
                                                    ])}
                                                    className="flex items-start gap-3 px-6 py-3 hover:bg-slate-50"
                                                >
                                                    <span className="flex-1 text-sm text-slate-800">
                                                        {item.question}
                                                    </span>
                                                    <span className="shrink-0 text-xs text-slate-400">
                                                        {formatRelativeTime(
                                                            item.asked_at,
                                                        )}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="px-6 pb-6 text-sm text-slate-500">
                                        Every question in this period was
                                        answered from your documents. 🎉
                                    </p>
                                )}
                            </Deferred>
                        </Card>

                        <Card>
                            <CardHeader
                                title="Rated not helpful"
                                description="Recent answers people gave a thumbs down."
                            />
                            <Deferred
                                data="negativeFeedback"
                                fallback={
                                    <div className="p-6">
                                        <ChartSkeleton rows={3} />
                                    </div>
                                }
                            >
                                {negativeFeedback &&
                                negativeFeedback.length > 0 ? (
                                    <ul className="divide-y divide-slate-100">
                                        {negativeFeedback.map((item) => (
                                            <li key={item.answer_id}>
                                                <Link
                                                    href={conversationShow([
                                                        workspace.id,
                                                        item.conversation_id,
                                                    ])}
                                                    className="block px-6 py-3 hover:bg-slate-50"
                                                >
                                                    <p className="text-sm font-medium text-slate-800">
                                                        {item.question}
                                                    </p>
                                                    <p className="mt-0.5 line-clamp-2 text-sm text-slate-500">
                                                        {item.answer}
                                                    </p>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="px-6 pb-6 text-sm text-slate-500">
                                        No negative ratings in this period.
                                    </p>
                                )}
                            </Deferred>
                        </Card>
                    </div>
                </div>
            )}
        </>
    );
}
