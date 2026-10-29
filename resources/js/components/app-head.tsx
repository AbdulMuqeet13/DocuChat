import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

/**
 * Page <title> that always carries the current white-label brand name.
 */
export function AppHead({
    title,
    children,
}: {
    title?: string;
    children?: ReactNode;
}) {
    const { brand } = usePage().props;

    return (
        <Head>
            <title>{title ? `${title} · ${brand.name}` : brand.name}</title>
            {children}
        </Head>
    );
}
