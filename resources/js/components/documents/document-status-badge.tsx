import { Badge } from '@/components/ui/badge';
import { Spinner } from '@/components/ui/spinner';
import type { DocumentStatus } from '@/types';

const tones = {
    queued: 'neutral',
    processing: 'info',
    ready: 'success',
    failed: 'danger',
} as const;

export function DocumentStatusBadge({
    status,
    label,
}: {
    status: DocumentStatus;
    label: string;
}) {
    return (
        <Badge tone={tones[status]}>
            {(status === 'queued' || status === 'processing') && (
                <Spinner className="size-3" />
            )}
            {label}
        </Badge>
    );
}
