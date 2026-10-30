import { useState } from 'react';
import { ThumbDownIcon, ThumbUpIcon } from '@/components/icons';
import { requestJson } from '@/lib/http';
import { cn } from '@/lib/utils';

type Feedback = 'up' | 'down' | null;

export function FeedbackButtons({
    url,
    initial,
}: {
    url: string;
    initial: Feedback;
}) {
    const [feedback, setFeedback] = useState<Feedback>(initial);

    async function choose(value: 'up' | 'down') {
        const next = feedback === value ? null : value;
        const previous = feedback;
        setFeedback(next);

        const result = await requestJson('PUT', url, { feedback: next });

        if (!result.ok) {
            setFeedback(previous);
        }
    }

    return (
        <div className="flex items-center gap-1">
            <button
                type="button"
                onClick={() => void choose('up')}
                aria-pressed={feedback === 'up'}
                aria-label="Helpful answer"
                title="Helpful"
                className={cn(
                    'rounded-md p-1.5 transition',
                    feedback === 'up'
                        ? 'bg-emerald-50 text-emerald-600'
                        : 'text-slate-400 hover:bg-slate-100 hover:text-slate-600',
                )}
            >
                <ThumbUpIcon className="size-4" />
            </button>
            <button
                type="button"
                onClick={() => void choose('down')}
                aria-pressed={feedback === 'down'}
                aria-label="Not helpful"
                title="Not helpful"
                className={cn(
                    'rounded-md p-1.5 transition',
                    feedback === 'down'
                        ? 'bg-red-50 text-red-600'
                        : 'text-slate-400 hover:bg-slate-100 hover:text-slate-600',
                )}
            >
                <ThumbDownIcon className="size-4" />
            </button>
        </div>
    );
}
