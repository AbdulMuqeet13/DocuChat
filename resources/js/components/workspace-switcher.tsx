import { Link, usePage } from '@inertiajs/react';
import { useCallback, useRef, useState } from 'react';
import {
    CheckIcon,
    ChevronUpDownIcon,
    GridIcon,
    PlusIcon,
} from '@/components/icons';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { useClickOutside } from '@/hooks/use-click-outside';
import { create, index, show } from '@/routes/workspaces';

export function WorkspaceSwitcher() {
    const { workspaces, currentWorkspaceId } = usePage().props;
    const [open, setOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);
    const close = useCallback(() => setOpen(false), []);

    useClickOutside(containerRef, close, open);

    const current = workspaces.find(
        (workspace) => workspace.id === currentWorkspaceId,
    );

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                aria-haspopup="listbox"
                aria-expanded={open}
                className="flex w-full items-center gap-3 rounded-lg bg-white px-2.5 py-2 text-left shadow-sm ring-1 ring-slate-200 transition hover:bg-slate-50"
            >
                {current ? (
                    <WorkspaceAvatar workspace={current} />
                ) : (
                    <span className="flex size-8 items-center justify-center rounded-md bg-slate-100 text-slate-500">
                        <GridIcon className="size-4" />
                    </span>
                )}
                <span className="min-w-0 flex-1">
                    <span className="block text-xs text-slate-500">
                        Workspace
                    </span>
                    <span className="block truncate text-sm font-medium text-slate-900">
                        {current?.name ?? 'Select a workspace'}
                    </span>
                </span>
                <ChevronUpDownIcon className="size-4 text-slate-400" />
            </button>

            {open && (
                <div className="absolute inset-x-0 top-full z-30 mt-2 overflow-hidden rounded-lg bg-white shadow-lg ring-1 ring-slate-200">
                    <ul role="listbox" className="max-h-72 overflow-y-auto p-1">
                        {workspaces.map((workspace) => (
                            <li key={workspace.id}>
                                <Link
                                    href={show(workspace.id)}
                                    onClick={close}
                                    className="flex items-center gap-3 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50"
                                >
                                    <WorkspaceAvatar
                                        workspace={workspace}
                                        className="size-6 text-xs"
                                    />
                                    <span className="flex-1 truncate">
                                        {workspace.name}
                                    </span>
                                    {workspace.id === currentWorkspaceId && (
                                        <CheckIcon className="size-4 text-brand" />
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <div className="grid border-t border-slate-100 p-1">
                        <Link
                            href={index()}
                            onClick={close}
                            className="flex items-center gap-2 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50"
                        >
                            <GridIcon className="size-4" />
                            All workspaces
                        </Link>
                        <Link
                            href={create()}
                            onClick={close}
                            className="flex items-center gap-2 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50"
                        >
                            <PlusIcon className="size-4" />
                            New workspace
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
