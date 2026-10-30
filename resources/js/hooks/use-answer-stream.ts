import { useCallback, useEffect, useRef } from 'react';
import type { ChatMessageItem } from '@/types';

type StreamHandlers = {
    onDelta: (messageId: number, offset: number, text: string) => void;
    onDone: (message: ChatMessageItem) => void;
};

/**
 * Follows queued answers over server-sent events ("delta" chunks, then "done").
 */
export function useAnswerStream({ onDelta, onDone }: StreamHandlers) {
    const sources = useRef(new Map<number, EventSource>());
    const handlers = useRef({ onDelta, onDone });
    handlers.current = { onDelta, onDone };

    const follow = useCallback((messageId: number, url: string) => {
        sources.current.get(messageId)?.close();

        const source = new EventSource(url, { withCredentials: true });
        sources.current.set(messageId, source);

        source.addEventListener('delta', (event) => {
            const { offset, text } = JSON.parse(
                (event as MessageEvent).data,
            ) as { offset: number; text: string };
            handlers.current.onDelta(messageId, offset, text);
        });

        source.addEventListener('done', (event) => {
            source.close();
            sources.current.delete(messageId);
            handlers.current.onDone(
                JSON.parse((event as MessageEvent).data) as ChatMessageItem,
            );
        });

        source.onerror = () => {
            // EventSource reconnects on its own. The server then replays from
            // offset 0, and offsets let the caller overwrite instead of append.
            if (source.readyState === EventSource.CLOSED) {
                sources.current.delete(messageId);
            }
        };
    }, []);

    useEffect(() => {
        const active = sources.current;

        return () => active.forEach((source) => source.close());
    }, []);

    return { follow };
}
