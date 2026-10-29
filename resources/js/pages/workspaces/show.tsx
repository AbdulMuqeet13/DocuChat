import { AppHead } from '@/components/app-head';
import {
    ChatIcon,
    CheckCircleIcon,
    CodeIcon,
    DocumentIcon,
    SettingsIcon,
} from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { edit } from '@/routes/workspaces';
import type { Workspace } from '@/types';

const steps = [
    {
        title: 'Add your documents',
        description:
            'Upload PDFs, Word files or text, or import a web page. They are processed in the background.',
        icon: <DocumentIcon />,
    },
    {
        title: 'Test the assistant',
        description:
            'Ask questions in the chat console and check that answers cite the right sources.',
        icon: <ChatIcon />,
    },
    {
        title: 'Embed it on your website',
        description:
            'Copy one script tag to add a branded chat bubble to any site.',
        icon: <CodeIcon />,
    },
];

export default function ShowWorkspace({ workspace }: { workspace: Workspace }) {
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

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader
                        title="Get started"
                        description="Three steps to a working assistant."
                    />
                    <ol className="divide-y divide-slate-100">
                        {steps.map((step, position) => (
                            <li
                                key={step.title}
                                className="flex items-start gap-4 px-6 py-5"
                            >
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand">
                                    {step.icon}
                                </span>
                                <div>
                                    <p className="text-sm font-medium text-slate-900">
                                        {position + 1}. {step.title}
                                    </p>
                                    <p className="mt-1 text-sm text-slate-500">
                                        {step.description}
                                    </p>
                                </div>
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
