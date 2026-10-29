import { Input } from '@/components/ui/input';

type ColorInputProps = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    invalid?: boolean;
};

export function ColorInput({ id, value, onChange, invalid }: ColorInputProps) {
    const isValidHex = /^#[0-9a-fA-F]{6}$/.test(value);

    return (
        <div className="flex items-center gap-3">
            <input
                type="color"
                aria-label="Pick a color"
                value={isValidHex ? value : '#000000'}
                onChange={(event) => onChange(event.target.value)}
                className="size-10 shrink-0 cursor-pointer rounded-lg border border-slate-300 bg-white p-1"
            />
            <Input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                maxLength={7}
                placeholder="#4f46e5"
                aria-invalid={invalid || undefined}
                className="w-32 font-mono uppercase"
            />
        </div>
    );
}
