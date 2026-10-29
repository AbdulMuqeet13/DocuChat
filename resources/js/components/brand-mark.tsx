import { usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

/**
 * The installation's logo and name, falling back to a colored initial.
 */
export function BrandMark({
    className,
    showName = true,
}: {
    className?: string;
    showName?: boolean;
}) {
    const { brand } = usePage().props;

    return (
        <span className={cn('flex min-w-0 items-center gap-2.5', className)}>
            {brand.logoUrl ? (
                <img
                    src={brand.logoUrl}
                    alt=""
                    className="size-8 shrink-0 rounded-lg object-contain"
                />
            ) : (
                <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand text-sm font-bold text-brand-foreground">
                    {brand.name.charAt(0).toUpperCase()}
                </span>
            )}
            {showName && (
                <span className="truncate text-base font-semibold text-slate-900">
                    {brand.name}
                </span>
            )}
        </span>
    );
}
