import { usePage } from '@inertiajs/react';
import { AlertIcon } from '@/components/icons';

/**
 * Explains the demo's ground rules, and loudly says when AI is paused for the day.
 */
export function DemoBanner() {
    const { demo } = usePage().props;

    if (!demo.enabled) {
        return null;
    }

    if (demo.aiPaused) {
        return (
            <div
                role="status"
                className="flex items-center justify-center gap-2 bg-amber-100 px-4 py-2 text-center text-sm text-amber-900"
            >
                <AlertIcon className="size-4 shrink-0" />
                The demo has reached its AI usage limit for today. Browsing
                still works; questions and new documents will be back tomorrow.
            </div>
        );
    }

    return (
        <div className="bg-brand px-4 py-1.5 text-center text-xs text-brand-foreground">
            {demo.isSandbox ? 'Your private demo copy' : 'Demo environment'} ·
            data resets daily at {demo.resetTime} · usage limits apply
        </div>
    );
}
