export function ChartSkeleton({ rows = 0 }: { rows?: number }) {
    if (rows > 0) {
        return (
            <div className="grid animate-pulse gap-4" aria-label="Loading">
                {Array.from({ length: rows }, (_, index) => (
                    <div key={index} className="grid gap-1.5">
                        <div className="h-3 w-1/3 rounded bg-slate-200" />
                        <div className="h-2 rounded-full bg-slate-100" />
                    </div>
                ))}
            </div>
        );
    }

    return (
        <div
            className="flex h-44 animate-pulse items-end gap-1"
            aria-label="Loading"
        >
            {[40, 65, 30, 80, 55, 70, 45, 90, 60, 35, 75, 50].map(
                (height, index) => (
                    <div
                        key={index}
                        className="flex-1 rounded-t bg-slate-200"
                        style={{ height: `${height}%` }}
                    />
                ),
            )}
        </div>
    );
}
