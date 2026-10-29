import { cn } from '@/lib/utils';

export const PRESET_COLORS = [
    '#4f46e5',
    '#0ea5e9',
    '#0d9488',
    '#16a34a',
    '#ca8a04',
    '#ea580c',
    '#dc2626',
    '#db2777',
    '#7c3aed',
    '#334155',
];

export function ColorSwatches({
    value,
    onChange,
}: {
    value: string;
    onChange: (color: string) => void;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            {PRESET_COLORS.map((color) => (
                <button
                    key={color}
                    type="button"
                    onClick={() => onChange(color)}
                    aria-label={`Use color ${color}`}
                    aria-pressed={value.toLowerCase() === color}
                    style={{ backgroundColor: color }}
                    className={cn(
                        'size-7 rounded-full ring-offset-2 transition',
                        value.toLowerCase() === color
                            ? 'ring-2 ring-slate-900'
                            : 'hover:scale-110',
                    )}
                />
            ))}
        </div>
    );
}
