import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/workspaces/documents/web-pages';

export function WebPageImportForm({
    workspaceId,
    disabled = false,
}: {
    workspaceId: number;
    disabled?: boolean;
}) {
    return (
        <Form
            {...store.form(workspaceId)}
            resetOnSuccess
            options={{ preserveScroll: true }}
            className="grid gap-2"
        >
            {({ errors, processing }) => (
                <>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Input
                            name="url"
                            type="url"
                            inputMode="url"
                            placeholder="https://www.example.com/pricing"
                            aria-label="Web page address"
                            aria-invalid={!!errors.url || undefined}
                            disabled={disabled}
                            required
                        />
                        <Button
                            type="submit"
                            variant="secondary"
                            loading={processing}
                            disabled={disabled}
                        >
                            Import page
                        </Button>
                    </div>
                    {errors.url ? (
                        <p className="text-sm text-red-600" role="alert">
                            {errors.url}
                        </p>
                    ) : (
                        <p className="text-xs text-slate-500">
                            We read the page's main text once. Re-import to pick
                            up later changes.
                        </p>
                    )}
                </>
            )}
        </Form>
    );
}
