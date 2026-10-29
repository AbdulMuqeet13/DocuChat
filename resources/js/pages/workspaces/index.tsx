import { Link } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { ChevronRightIcon, GridIcon, PlusIcon } from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { create, show } from '@/routes/workspaces';
import type { Permission, Workspace } from '@/types';

export default function WorkspacesIndex({
    workspaces,
    createPermission,
}: {
    workspaces: Workspace[];
    createPermission: Permission;
}) {
    return (
        <>
            <AppHead title="Workspaces" />
            <PageHeader
                title="Workspaces"
                description="Each workspace is one business with its own documents, assistant and website widget."
                actions={
                    createPermission.allowed && (
                        <ButtonLink
                            href={create()}
                            icon={<PlusIcon className="size-4" />}
                        >
                            New workspace
                        </ButtonLink>
                    )
                }
            />

            {!createPermission.allowed && createPermission.message && (
                <Alert tone="info" className="mb-6">
                    {createPermission.message}
                </Alert>
            )}

            {workspaces.length === 0 ? (
                <EmptyState
                    icon={<GridIcon />}
                    title="No workspaces yet"
                    description="Create a workspace for your first client to start uploading documents and training their assistant."
                    action={
                        <ButtonLink
                            href={create()}
                            icon={<PlusIcon className="size-4" />}
                        >
                            Create workspace
                        </ButtonLink>
                    }
                />
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {workspaces.map((workspace) => (
                        <li key={workspace.id}>
                            <Link
                                href={show(workspace.id)}
                                className="group flex h-full flex-col rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-md hover:ring-slate-300"
                            >
                                <div className="flex items-center gap-3">
                                    <WorkspaceAvatar
                                        workspace={workspace}
                                        className="size-10 text-base"
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-semibold text-slate-900">
                                            {workspace.name}
                                        </p>
                                        <p className="truncate text-sm text-slate-500">
                                            {workspace.assistant_name}
                                        </p>
                                    </div>
                                    <ChevronRightIcon className="size-5 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500" />
                                </div>
                                <p className="mt-4 line-clamp-2 text-sm text-slate-600">
                                    {workspace.welcome_message}
                                </p>
                                <div className="mt-4 flex items-center gap-2">
                                    <span
                                        className="size-3 rounded-full"
                                        style={{
                                            backgroundColor:
                                                workspace.brand_color,
                                        }}
                                    />
                                    <span className="font-mono text-xs text-slate-500 uppercase">
                                        {workspace.brand_color}
                                    </span>
                                    {workspace.is_sample && (
                                        <Badge tone="info" className="ml-auto">
                                            Sample
                                        </Badge>
                                    )}
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
