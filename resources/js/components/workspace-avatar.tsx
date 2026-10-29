import type { WorkspaceSummary } from '@/types';
import { cn } from '@/lib/utils';

export function WorkspaceAvatar({
    workspace,
    className,
}: {
    workspace: Pick<WorkspaceSummary, 'name' | 'brand_color' | 'logo_url'>;
    className?: string;
}) {
    if (workspace.logo_url) {
        return (
            <img
                src={workspace.logo_url}
                alt=""
                className={cn(
                    'size-8 shrink-0 rounded-md bg-white object-contain ring-1 ring-slate-200',
                    className,
                )}
            />
        );
    }

    return (
        <span
            style={{ backgroundColor: workspace.brand_color }}
            className={cn(
                'flex size-8 shrink-0 items-center justify-center rounded-md text-sm font-semibold text-white',
                className,
            )}
        >
            {workspace.name.charAt(0).toUpperCase()}
        </span>
    );
}
