import type { Auth } from '@/types/auth';
import type { Brand, Toast, WorkspaceSummary } from '@/types/models';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            brand: Brand;
            auth: Auth;
            workspaces: WorkspaceSummary[];
            currentWorkspaceId: number | null;
            demo: {
                enabled: boolean;
                resetTime: string | null;
                aiPaused: boolean;
                isSandbox: boolean;
            };
            status: string | null;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: Toast;
        };
    }
}
