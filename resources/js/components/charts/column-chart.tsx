import { useId, useState } from 'react';
import { formatShortDate } from '@/lib/format';
import { cn } from '@/lib/utils';

type Point = { date: string; value: number };

type ColumnChartProps = {
    points: Point[];
    /** Formats values for the axis, tooltip and table. */
    formatValue: (value: number) => string;
    valueLabel: string;
    height?: number;
};

function niceMax(max: number): number {
    if (max <= 0) {
        return 1;
    }

    const magnitude = 10 ** Math.floor(Math.log10(max));
    const step =
        [1, 2, 2.5, 5, 10].find((multiple) => multiple * magnitude >= max) ??
        10;

    return step * magnitude;
}

/**
 * Single-series column chart over time. One series, so no legend: the card
 * title names what is plotted. Every column has a hover/focus tooltip, and a
 * table view keeps every value reachable without hovering.
 */
export function ColumnChart({
    points,
    formatValue,
    valueLabel,
    height = 180,
}: ColumnChartProps) {
    const [active, setActive] = useState<number | null>(null);
    const [showTable, setShowTable] = useState(false);
    const tableId = useId();
    const max = niceMax(Math.max(0, ...points.map((point) => point.value)));
    const ticks = [max, max / 2, 0];
    const labelEvery = Math.ceil(points.length / 6);

    return (
        <div>
            <div className="mb-3 flex justify-end">
                <button
                    type="button"
                    onClick={() => setShowTable((value) => !value)}
                    aria-expanded={showTable}
                    aria-controls={tableId}
                    className="text-xs font-medium text-slate-500 hover:text-slate-800"
                >
                    {showTable ? 'View as chart' : 'View as table'}
                </button>
            </div>

            {showTable ? (
                <div id={tableId} className="max-h-64 overflow-y-auto">
                    <table className="w-full text-sm">
                        <thead className="sticky top-0 bg-white text-left text-xs text-slate-500">
                            <tr>
                                <th className="py-1.5 font-medium">Date</th>
                                <th className="py-1.5 text-right font-medium">
                                    {valueLabel}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {[...points].reverse().map((point) => (
                                <tr key={point.date}>
                                    <td className="py-1.5 text-slate-600">
                                        {formatShortDate(point.date)}
                                    </td>
                                    <td className="py-1.5 text-right font-medium text-slate-900 tabular-nums">
                                        {formatValue(point.value)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="flex gap-3">
                    <div
                        className="flex flex-col justify-between text-right text-[11px] text-slate-400 tabular-nums"
                        style={{ height }}
                        aria-hidden="true"
                    >
                        {ticks.map((tick) => (
                            <span
                                key={tick}
                                className="-translate-y-1/2 first:translate-y-0 last:translate-y-0"
                            >
                                {formatValue(tick)}
                            </span>
                        ))}
                    </div>
                    <div className="min-w-0 flex-1">
                        <div
                            className="relative border-b border-slate-200"
                            style={{ height }}
                        >
                            <div
                                className="pointer-events-none absolute inset-x-0 top-0 border-t border-slate-100"
                                aria-hidden="true"
                            />
                            <div
                                className="pointer-events-none absolute inset-x-0 top-1/2 border-t border-slate-100"
                                aria-hidden="true"
                            />
                            <div
                                className="absolute inset-0 flex items-end gap-0.5"
                                role="list"
                                aria-label={`${valueLabel} per day`}
                                onPointerLeave={() => setActive(null)}
                            >
                                {points.map((point, index) => {
                                    const barHeight =
                                        point.value === 0
                                            ? 0
                                            : Math.max(
                                                  2,
                                                  (point.value / max) * height,
                                              );

                                    return (
                                        <div
                                            key={point.date}
                                            role="listitem"
                                            tabIndex={0}
                                            aria-label={`${formatShortDate(point.date)}: ${formatValue(point.value)}`}
                                            onPointerEnter={() =>
                                                setActive(index)
                                            }
                                            onFocus={() => setActive(index)}
                                            onBlur={() => setActive(null)}
                                            className="group relative flex h-full flex-1 items-end justify-center outline-none"
                                        >
                                            <div
                                                className={cn(
                                                    'w-full max-w-6 rounded-t bg-brand transition-opacity',
                                                    active !== null &&
                                                        active !== index &&
                                                        'opacity-50',
                                                )}
                                                style={{ height: barHeight }}
                                            />
                                            {active === index && (
                                                <div className="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 -translate-x-1/2 rounded-lg bg-slate-900 px-2.5 py-1.5 text-center whitespace-nowrap shadow-lg">
                                                    <p className="text-sm font-semibold text-white tabular-nums">
                                                        {formatValue(
                                                            point.value,
                                                        )}
                                                    </p>
                                                    <p className="text-[11px] text-slate-300">
                                                        {formatShortDate(
                                                            point.date,
                                                        )}
                                                    </p>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                        <div
                            className="mt-1.5 flex gap-0.5 text-[11px] text-slate-400"
                            aria-hidden="true"
                        >
                            {points.map((point, index) => (
                                <span
                                    key={point.date}
                                    className="flex-1 text-center whitespace-nowrap"
                                >
                                    {index % labelEvery === 0
                                        ? formatShortDate(point.date)
                                        : ''}
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
