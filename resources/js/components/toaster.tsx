import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AlertIcon, CheckCircleIcon, CloseIcon } from '@/components/icons';
import type { Toast } from '@/types';
import { cn } from '@/lib/utils';

type QueuedToast = Toast & { id: number };

const DISMISS_AFTER_MS = 4500;

/**
 * Shows the `toast` flash data sent by the server (Inertia::flash('toast', ...)).
 */
export function Toaster() {
    const [toasts, setToasts] = useState<QueuedToast[]>([]);

    useEffect(() => {
        const show = (toast: Toast) => {
            const id = Date.now() + Math.random();
            setToasts((current) => [...current, { ...toast, id }]);
            window.setTimeout(
                () =>
                    setToasts((current) =>
                        current.filter((item) => item.id !== id),
                    ),
                DISMISS_AFTER_MS,
            );
        };

        const removeFlash = router.on('flash', (event) => {
            if (event.detail.flash.toast) {
                show(event.detail.flash.toast);
            }
        });

        // A page visit that never reached the server (offline, DNS, timeout).
        const removeNetworkError = router.on('networkError', () => {
            show({
                type: 'error',
                message:
                    'Could not reach the server. Check your connection and try again.',
            });
        });

        return () => {
            removeFlash();
            removeNetworkError();
        };
    }, []);

    return (
        <div
            aria-live="polite"
            className="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
        >
            {toasts.map((toast) => {
                const Icon =
                    toast.type === 'success' ? CheckCircleIcon : AlertIcon;

                return (
                    <div
                        key={toast.id}
                        className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg bg-white p-4 shadow-lg ring-1 ring-slate-200"
                    >
                        <Icon
                            className={cn(
                                'size-5 shrink-0',
                                toast.type === 'success'
                                    ? 'text-emerald-500'
                                    : 'text-red-500',
                            )}
                        />
                        <p className="flex-1 text-sm text-slate-700">
                            {toast.message}
                        </p>
                        <button
                            type="button"
                            aria-label="Dismiss"
                            onClick={() =>
                                setToasts((current) =>
                                    current.filter(
                                        (item) => item.id !== toast.id,
                                    ),
                                )
                            }
                            className="text-slate-400 hover:text-slate-600"
                        >
                            <CloseIcon className="size-4" />
                        </button>
                    </div>
                );
            })}
        </div>
    );
}
