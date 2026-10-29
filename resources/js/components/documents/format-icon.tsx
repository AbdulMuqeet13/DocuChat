import { cn } from '@/lib/utils';

const styles: Record<string, string> = {
    pdf: 'bg-red-50 text-red-700 ring-red-200',
    docx: 'bg-blue-50 text-blue-700 ring-blue-200',
    md: 'bg-violet-50 text-violet-700 ring-violet-200',
    txt: 'bg-slate-100 text-slate-700 ring-slate-200',
    html: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
};

export function FormatIcon({ format }: { format: string }) {
    return (
        <span
            className={cn(
                'flex size-10 shrink-0 items-center justify-center rounded-lg text-[10px] font-bold uppercase ring-1 ring-inset',
                styles[format] ?? styles.txt,
            )}
        >
            {format === 'html' ? 'WEB' : format}
        </span>
    );
}
