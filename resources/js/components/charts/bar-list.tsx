type BarListItem = { label: string; value: number; detail?: string };

/**
 * Ranked horizontal bars with the value at the tip. Every value is printed, so
 * nothing is hidden behind hover.
 */
export function BarList({
    items,
    formatValue = (value) => String(value),
}: {
    items: BarListItem[];
    formatValue?: (value: number) => string;
}) {
    const max = Math.max(1, ...items.map((item) => item.value));

    return (
        <ul className="grid gap-3">
            {items.map((item) => (
                <li key={item.label} title={item.detail}>
                    <div className="mb-1 flex items-baseline justify-between gap-3 text-sm">
                        <span className="truncate text-slate-700">
                            {item.label}
                        </span>
                        <span className="shrink-0 font-medium text-slate-900 tabular-nums">
                            {formatValue(item.value)}
                        </span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100">
                        <div
                            className="h-2 rounded-full bg-brand"
                            style={{
                                width: `${Math.max(2, (item.value / max) * 100)}%`,
                            }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}
