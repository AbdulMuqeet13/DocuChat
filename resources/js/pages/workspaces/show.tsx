import { Link } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import {
    ChartIcon,
    ChatIcon,
    CheckCircleIcon,
    ChevronRightIcon,
    CodeIcon,
    DocumentIcon,
    SettingsIcon,
} from '@/components/icons';
import { StatTile } from '@/components/insights/stat-tile';
import { PageHeader } from '@/components/page-header';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/workspaces';
import { index as chatIndex } from '@/routes/workspaces/chat';
import { index as documentsIndex } from '@/routes/workspaces/documents';
import { show as insightsShow } from '@/routes/workspaces/insights';
import { edit as widgetEdit } from '@/routes/workspaces/widget';
import type { Workspace } from '@/types';

type Overview = {
    documents: number;
    readyDocuments: number;
    questionsLast30Days: number;
    unansweredLast30Days: number;
    hasConversations: boolean;
    allowedDomains: number;
};

export default function ShowWorkspace({
    workspace,
    overview,
}: {
    workspace: Workspace;
    overview: Overview;
}) {
    const steps = [
        {
            title: 'Add your documents',
            description:
                overview.documents > 0
                    ? `${overview.readyDocuments} of ${overview.documents} documents ready to answer from.`
                    : 'Upload PDFs, Word files or text, or import a web page. They are processed in the background.',
            done: overview.readyDocuments > 0,
            href: documentsIndex.url(workspace.id),
            icon: <DocumentIcon />,
        },
        {
            title: 'Test the assistant',
            description:
                'Ask questions in the chat console and check that answers cite the right sources.',
            done: overview.hasConversations,
            href: chatIndex.url(workspace.id),
            icon: <ChatIcon />,
        },
        {
            title: 'Embed it on your website',
            description:
                overview.allowedDomains > 0
                    ? `Enabled on ${overview.allowedDomains} ${overview.allowedDomains === 1 ? 'website' : 'websites'}.`
                    : 'Copy one script tag and allow your domain to add a branded chat bubble.',
            done: overview.allowedDomains > 0,
            href: widgetEdit.url(workspace.id),
            icon: <CodeIcon />,
        },
    ];
    const completed = steps.filter((step) => step.done).length;

    return (
        <>
            <AppHead title={workspace.name} />
            <PageHeader
                eyebrow={
                    workspace.is_sample && (
                        <Badge tone="info">Sample workspace</Badge>
                    )
                }
                title={workspace.name}
                description={`${workspace.assistant_name} answers questions from ${workspace.name}'s own documents, with citations.`}
                actions={
                    <ButtonLink
                        href={edit(workspace.id)}
                        variant="secondary"
                        icon={<SettingsIcon className="size-4" />}
                    >
                        Settings
                    </ButtonLink>
                }
            />

            <div className="mb-6 grid gap-4 sm:grid-cols-3">
                <StatTile
                    label="Documents ready"
                    value={formatNumber(overview.readyDocuments)}
                    hint={
                        overview.documents > overview.readyDocuments
                            ? `${overview.documents - overview.readyDocuments} processing or failed`
                            : 'All processed'
                    }
                />
                <StatTile
                    label="Questions, last 30 days"
                    value={formatNumber(overview.questionsLast30Days)}
                />
                <StatTile
                    label="Couldn't answer, last 30 days"
                    value={formatNumber(overview.unansweredLast30Days)}
                    hint={
                        <Link
                            href={insightsShow.url(workspace.id)}
                            className="inline-flex items-center gap-1 font-medium text-brand hover:text-brand-strong"
                        >
                            <ChartIcon className="size-3.5" /> View insights
                        </Link>
                    }
                />
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader
                        title="Setup checklist"
                        description={`${completed} of ${steps.length} steps done.`}
                    />
                    <ol className="divide-y divide-slate-100">
                        {steps.map((step, position) => (
                            <li key={step.title}>
                                <Link
                                    href={step.href}
                                    className="group flex items-start gap-4 px-6 py-5 hover:bg-slate-50"
                                >
                                    <span
                                        className={cn(
                                            'flex size-10 shrink-0 items-center justify-center rounded-full',
                                            step.done
                                                ? 'bg-emerald-50 text-emerald-600'
                                                : 'bg-brand-soft text-brand',
                                        )}
                                    >
                                        {step.done ? (
                                            <CheckCircleIcon />
                                        ) : (
                                            step.icon
                                        )}
                                    </span>
                                    <div className="flex-1">
                                        <p
                                            className={cn(
                                                'text-sm font-medium',
                                                step.done
                                                    ? 'text-slate-500'
                                                    : 'text-slate-900',
                                            )}
                                        >
                                            {position + 1}. {step.title}
                                        </p>
                                        <p className="mt-1 text-sm text-slate-500">
                                            {step.description}
                                        </p>
                                    </div>
                                    <ChevronRightIcon className="mt-2 size-5 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500" />
                                </Link>
                            </li>
                        ))}
                    </ol>
                </Card>

                <Card>
                    <CardHeader
                        title="Assistant"
                        description="How visitors see it."
                    />
                    <div className="p-6">
                        <div className="overflow-hidden rounded-xl ring-1 ring-slate-200">
                            <div
                                className="flex items-center gap-3 px-4 py-3 text-white"
                                style={{
                                    backgroundColor: workspace.brand_color,
                                }}
                            >
                                <WorkspaceAvatar
                                    workspace={workspace}
                                    className="size-8 bg-white/20 ring-0"
                                />
                                <span className="text-sm font-semibold">
                                    {workspace.assistant_name}
                                </span>
                            </div>
                            <div className="bg-slate-50 p-4">
                                <p className="max-w-[90%] rounded-2xl rounded-tl-sm bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm ring-1 ring-slate-200">
                                    {workspace.welcome_message}
                                </p>
                            </div>
                        </div>
                        <p className="mt-4 flex items-center gap-2 text-xs text-slate-500">
                            <CheckCircleIcon className="size-4 text-emerald-500" />
                            Answers only from this workspace's documents.
                        </p>
                    </div>
                </Card>
            </div>
        </>
    );
}
