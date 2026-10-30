import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * True while an Inertia visit is in flight, so a page can dim its current
 * render instead of flashing skeletons when filters change.
 */
export function useNavigationPending(): boolean {
    const [pending, setPending] = useState(false);

    useEffect(() => {
        const removeStart = router.on('start', () => setPending(true));
        const removeFinish = router.on('finish', () => setPending(false));

        return () => {
            removeStart();
            removeFinish();
        };
    }, []);

    return pending;
}
