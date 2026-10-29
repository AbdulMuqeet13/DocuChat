import { useEffect } from 'react';
import type { RefObject } from 'react';

export function useClickOutside(
    ref: RefObject<HTMLElement | null>,
    onOutsideClick: () => void,
    enabled = true,
) {
    useEffect(() => {
        if (!enabled) {
            return;
        }

        const handlePointerDown = (event: PointerEvent) => {
            if (ref.current && !ref.current.contains(event.target as Node)) {
                onOutsideClick();
            }
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onOutsideClick();
            }
        };

        document.addEventListener('pointerdown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('pointerdown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [ref, onOutsideClick, enabled]);
}
