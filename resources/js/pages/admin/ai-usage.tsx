import { Deferred } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { BarList } from '@/components/charts/bar-list';
import { ColumnChart } from '@/components/charts/column-chart';
import { ChartSkeleton } from '@/components/insights/chart-skeleton';
import { PeriodFilter } from '@/components/insights/period-filter';
import { StatTile } from '@/components/insights/stat-tile';
import { PageHeader } from '@/components/page-header';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Card, CardHeader } from '@/components/ui/card';
import { useNavigationPending } from '@/hooks/use-navigation-pending';
import {
    formatCompact,
    formatNumber,
    formatPercent,
    formatRelativeTime,
    formatUsd,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import { aiUsage } from '@/routes/admin';

type Summary = {
    spent_today: number;
    daily_cap: number | null;
    cap_enabled: boolean;
    period_cost: number;
    period_calls: number;
    period_tokens: number;
    failure_rate: number | null;
    average_cost_per_call: number | null;
};

type RecentCall = {
    id: number;
    feature: string;
    workspace: string | null;
    model: string;
    tokens: number;
    cost: number;
    duration_ms: number;
    status: 'success' | 'failed' | 'rate_limited' | 'timeout';
    error: string | null;
    created_at: string;
};

const statusTone = {
    success: 'success',
    failed: 'danger',
    rate_limited: 'warning',
    timeout: 'warning',
} as const;

function CapMeter({ spent, cap }: { spent: number; cap: number }) {
    const ratio = Math.min(1, cap > 0 ? spent / cap : 0);
    const tone =
        ratio >= 1 ? 'bg-red-500' : ratio >= 0.8 ? 'bg-amber-500' : 'bg-brand';

    return (
        <div>
            <div className="h-2 rounded-full bg-slate-100">
                <div
                    className={cn('h-2 rounded-full', tone)}
                    style={{ width: `${Math.max(ratio * 100, 2)}%` }}
                />
            </div>
            <p className="mt-1.5 text-xs text-slate-500">
                {formatUsd(spent)} of {formatUsd(cap)} daily cap
                {ratio >= 1 && ' · AI features are paused until tomorrow'}
            </p>
        </div>
    );
}

export default function AiUsage({
    days,
    periodOptions,
    summary,
    costPerDay,
    byFeature,
    byModel,
    recentCalls,
}: {
    days: number;
    periodOptions: number[];
    summary: Summary;
    costPerDay?: { date: string; cost: number; calls: number }[];
    byFeature?: {
        feature: string;
        label: string;
        cost: number;
        calls: number;
        tokens: number;
    }[];
    byModel?: {
        provider: string;
        model: string;
        cost: number;
        calls: number;
        average_ms: number;
    }[];
    recentCalls?: RecentCall[];
}) {
    const pending = useNavigationPending();

    return (
        <>
            <AppHead title="AI usage" />
            <PageHeader
                title="AI usage & cost"
                description="Every AI call across all workspaces, with estimated cost from the configured model prices."
            />

            <div className="mb-6">
                <PeriodFilter
                    days={days}
                    options={periodOptions}
                    baseUrl={aiUsage.url()}
                />
            </div>

            <div
                className={cn(
                    'grid gap-6 transition-opacity',
                    pending && 'opacity-60',
                )}
            >
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-5">
                        <p className="text-sm text-slate-500">Spent today</p>
                        <p className="mt-2 mb-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                            {formatUsd(summary.spent_today)}
                        </p>
                        {summary.cap_enabled && summary.daily_cap !== null ? (
                            <CapMeter
                                spent={summary.spent_today}
                                cap={summary.daily_cap}
                            />
                        ) : (
                            <p className="text-xs text-slate-500">
                                No daily cap (demo mode is off)
                            </p>
                        )}
                    </Card>
                    <StatTile
                        label={`Cost, last ${days} days`}
                        value={formatUsd(summary.period_cost)}
                        hint={
                            summary.average_cost_per_call !== null
                                ? `${formatUsd(summary.average_cost_per_call)} per call on average`
                                : undefined
                        }
                    />
                    <StatTile
                        label="AI calls"
                        value={formatNumber(summary.period_calls)}
                        hint={`${formatCompact(summary.period_tokens)} tokens`}
                    />
                    <StatTile
                        label="Failed calls"
                        value={formatPercent(summary.failure_rate)}
                        hint="Errors, timeouts and rate limits"
                    />
                </div>

                {summary.period_calls === 0 && (
                    <Alert tone="info">
                        No AI calls in this period yet. Usage appears as soon as
                        documents are processed or questions are asked.
                    </Alert>
                )}

                <Card>
                    <CardHeader
                        title="Cost per day"
                        description="Estimated USD."
                    />
                    <div className="p-6">
                        <Deferred
                            data="costPerDay"
                            fallback={<ChartSkeleton />}
                        >
                            <ColumnChart
                                points={(costPerDay ?? []).map((point) => ({
                                    date: point.date,
                                    value: point.cost,
                                }))}
                                formatValue={formatUsd}
                                valueLabel="Cost"
                            />
                        </Deferred>
                    </div>
                </Card>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader title="Cost by feature" />
                        <div className="p-6">
                            <Deferred
                                data="byFeature"
                                fallback={<ChartSkeleton rows={4} />}
                            >
                                {byFeature && byFeature.length > 0 ? (
                                    <BarList
                                        items={byFeature.map((row) => ({
                                            label: row.label,
                                            value: row.cost,
                                            detail: `${formatNumber(row.calls)} calls · ${formatCompact(row.tokens)} tokens`,
                                        }))}
                                        formatValue={formatUsd}
                                    />
                                ) : (
                                    <p className="text-sm text-slate-500">
                                        No usage yet.
                                    </p>
                                )}
                            </Deferred>
                        </div>
                    </Card>
                    <Card>
                        <CardHeader title="By model" />
                        <Deferred
                            data="byModel"
                            fallback={
                                <div className="p-6">
                                    <ChartSkeleton rows={3} />
                                </div>
                            }
                        >
                            {byModel && byModel.length > 0 ? (
                                <table className="w-full text-sm">
                                    <thead className="text-left text-xs text-slate-500">
                                        <tr>
                                            <th className="px-6 py-2 font-medium">
                                                Model
                                            </th>
                                            <th className="px-6 py-2 text-right font-medium">
                                                Calls
                                            </th>
                                            <th className="px-6 py-2 text-right font-medium">
                                                Avg time
                                            </th>
                                            <th className="px-6 py-2 text-right font-medium">
                                                Cost
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {byModel.map((row) => (
                                            <tr
                                                key={`${row.provider}-${row.model}`}
                                            >
                                                <td className="px-6 py-2.5">
                                                    <p className="font-medium text-slate-900">
                                                        {row.model}
                                                    </p>
                                                    <p className="text-xs text-slate-500">
                                                        {row.provider}
                                                    </p>
                                                </td>
                                                <td className="px-6 py-2.5 text-right tabular-nums">
                                                    {formatNumber(row.calls)}
                                                </td>
                                                <td className="px-6 py-2.5 text-right tabular-nums">
                                                    {(
                                                        row.average_ms / 1000
                                                    ).toFixed(1)}
                                                    s
                                                </td>
                                                <td className="px-6 py-2.5 text-right font-medium tabular-nums">
                                                    {formatUsd(row.cost)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            ) : (
                                <p className="px-6 pb-6 text-sm text-slate-500">
                                    No usage yet.
                                </p>
                            )}
                        </Deferred>
                    </Card>
                </div>

                <Card className="overflow-hidden">
                    <CardHeader
                        title="Recent calls"
                        description="The latest 25 AI requests."
                    />
                    <Deferred
                        data="recentCalls"
                        fallback={
                            <div className="p-6">
                                <ChartSkeleton rows={4} />
                            </div>
                        }
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="bg-slate-50 text-left text-xs text-slate-500">
                                    <tr>
                                        <th className="px-6 py-2 font-medium">
                                            When
                                        </th>
                                        <th className="px-6 py-2 font-medium">
                                            Feature
                                        </th>
                                        <th className="px-6 py-2 font-medium">
                                            Workspace
                                        </th>
                                        <th className="px-6 py-2 font-medium">
                                            Status
                                        </th>
                                        <th className="px-6 py-2 text-right font-medium">
                                            Tokens
                                        </th>
                                        <th className="px-6 py-2 text-right font-medium">
                                            Cost
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {(recentCalls ?? []).map((call) => (
                                        <tr
                                            key={call.id}
                                            title={call.error ?? undefined}
                                        >
                                            <td className="px-6 py-2.5 whitespace-nowrap text-slate-500">
                                                {formatRelativeTime(
                                                    call.created_at,
                                                )}
                                            </td>
                                            <td className="px-6 py-2.5 whitespace-nowrap">
                                                {call.feature}
                                            </td>
                                            <td className="px-6 py-2.5 whitespace-nowrap text-slate-600">
                                                {call.workspace ?? '—'}
                                            </td>
                                            <td className="px-6 py-2.5">
                                                <Badge
                                                    tone={
                                                        statusTone[call.status]
                                                    }
                                                >
                                                    {call.status.replace(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </Badge>
                                            </td>
                                            <td className="px-6 py-2.5 text-right tabular-nums">
                                                {formatNumber(call.tokens)}
                                            </td>
                                            <td className="px-6 py-2.5 text-right tabular-nums">
                                                {formatUsd(call.cost)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </Deferred>
                </Card>
            </div>
        </>
    );
}
