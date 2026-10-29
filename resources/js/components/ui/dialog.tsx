import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';

type DialogProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: ReactNode;
    children?: ReactNode;
    footer?: ReactNode;
};

/**
 * Accessible modal built on the native <dialog> element (focus trap, Esc to close).
 */
export function Dialog({
    open,
    onClose,
    title,
    description,
    children,
    footer,
}: DialogProps) {
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;

        if (!dialog) {
            return;
        }

        if (open && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog
            ref={ref}
            onClose={onClose}
            onClick={(event) => {
                if (event.target === ref.current) {
                    onClose();
                }
            }}
            className="m-auto w-full max-w-md rounded-xl bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm"
        >
            <div className="p-6">
                <h2 className="text-lg font-semibold text-slate-900">
                    {title}
                </h2>
                {description && (
                    <div className="mt-2 text-sm text-slate-600">
                        {description}
                    </div>
                )}
                {children && <div className="mt-4">{children}</div>}
            </div>
            {footer && (
                <div className="flex justify-end gap-3 rounded-b-xl bg-slate-50 px-6 py-4">
                    {footer}
                </div>
            )}
        </dialog>
    );
}
