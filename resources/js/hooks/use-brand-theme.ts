import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Keeps the CSS brand variables in sync when the brand changes without a full
 * page load (for example right after saving the branding settings).
 */
export function useBrandTheme() {
    const { brand } = usePage().props;

    useEffect(() => {
        const root = document.documentElement;
        root.style.setProperty('--brand', brand.primaryColor);
        root.style.setProperty('--brand-foreground', brand.foregroundColor);
    }, [brand.primaryColor, brand.foregroundColor]);
}
