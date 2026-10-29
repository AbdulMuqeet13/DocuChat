import { useEffect, useState } from 'react';
import { buttonClasses } from '@/components/ui/button';
import { UploadIcon } from '@/components/icons';

type LogoInputProps = {
    id: string;
    currentUrl: string | null;
    file: File | null;
    removed: boolean;
    onFileChange: (file: File | null) => void;
    onRemove: () => void;
};

export function LogoInput({
    id,
    currentUrl,
    file,
    removed,
    onFileChange,
    onRemove,
}: LogoInputProps) {
    const [objectUrl, setObjectUrl] = useState<string | null>(null);

    useEffect(() => {
        if (!file) {
            setObjectUrl(null);

            return;
        }

        const url = URL.createObjectURL(file);
        setObjectUrl(url);

        return () => URL.revokeObjectURL(url);
    }, [file]);

    const previewUrl = objectUrl ?? (removed ? null : currentUrl);

    return (
        <div className="flex items-center gap-4">
            <div className="flex size-16 items-center justify-center overflow-hidden rounded-lg bg-slate-100 ring-1 ring-slate-200">
                {previewUrl ? (
                    <img
                        src={previewUrl}
                        alt="Logo preview"
                        className="size-full object-contain"
                    />
                ) : (
                    <span className="text-xs text-slate-400">No logo</span>
                )}
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <label
                    htmlFor={id}
                    className={buttonClasses('secondary', 'sm', 'cursor-pointer')}
                >
                    <UploadIcon className="size-4" />
                    Upload
                </label>
                <input
                    id={id}
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    className="sr-only"
                    onChange={(event) =>
                        onFileChange(event.target.files?.[0] ?? null)
                    }
                />
                {previewUrl && (
                    <button
                        type="button"
                        onClick={onRemove}
                        className={buttonClasses('ghost', 'sm')}
                    >
                        Remove
                    </button>
                )}
                <p className="w-full text-xs text-slate-500">
                    PNG, JPG or WebP, up to 1 MB.
                </p>
            </div>
        </div>
    );
}
