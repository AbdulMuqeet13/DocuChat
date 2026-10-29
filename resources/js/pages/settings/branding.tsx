import { router, useForm, usePage } from '@inertiajs/react';
import type { CSSProperties, FormEvent } from 'react';
import { AppHead } from '@/components/app-head';
import { ColorSwatches } from '@/components/color-swatches';
import { ChatIcon, DocumentIcon, HomeIcon } from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { ColorInput } from '@/components/ui/color-input';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { LogoInput } from '@/components/ui/logo-input';
import { update } from '@/routes/branding';
import { destroy as resetBrandPreview } from '@/routes/branding/preview';

type BrandingForm = {
    brand_name: string;
    primary_color: string;
    support_email: string;
    logo: File | null;
    remove_logo: boolean;
};

function BrandPreview({ name, color }: { name: string; color: string }) {
    const isValidColor = /^#[0-9a-fA-F]{6}$/.test(color);
    const style = (isValidColor ? { '--brand': color } : {}) as CSSProperties;

    return (
        <div
            style={style}
            className="overflow-hidden rounded-xl ring-1 ring-slate-200"
        >
            <div className="flex">
                <div className="w-40 space-y-1 border-r border-slate-200 bg-slate-50 p-3">
                    <div className="mb-3 flex items-center gap-2">
                        <span className="flex size-6 items-center justify-center rounded-md bg-brand text-xs font-bold text-white">
                            {(name || '?').charAt(0).toUpperCase()}
                        </span>
                        <span className="truncate text-xs font-semibold">
                            {name || 'Brand'}
                        </span>
                    </div>
                    {[
                        { label: 'Overview', icon: HomeIcon, active: true },
                        { label: 'Documents', icon: DocumentIcon },
                        { label: 'Chat', icon: ChatIcon },
                    ].map(({ label, icon: Icon, active }) => (
                        <div
                            key={label}
                            className={
                                active
                                    ? 'flex items-center gap-2 rounded-md bg-brand-soft px-2 py-1.5 text-xs font-medium text-brand-strong'
                                    : 'flex items-center gap-2 px-2 py-1.5 text-xs text-slate-500'
                            }
                        >
                            <Icon
                                className={
                                    active ? 'size-3.5 text-brand' : 'size-3.5'
                                }
                            />
                            {label}
                        </div>
                    ))}
                </div>
                <div className="flex-1 space-y-3 bg-white p-4">
                    <div className="h-3 w-1/2 rounded bg-slate-200" />
                    <div className="h-2 w-3/4 rounded bg-slate-100" />
                    <div className="h-2 w-2/3 rounded bg-slate-100" />
                    <span className="inline-block rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white">
                        Primary action
                    </span>
                </div>
            </div>
        </div>
    );
}

export default function Branding({
    savesForEveryone,
}: {
    savesForEveryone: boolean;
}) {
    const { brand } = usePage().props;

    const form = useForm<BrandingForm>({
        brand_name: brand.name,
        primary_color: brand.primaryColor,
        support_email: brand.supportEmail ?? '',
        logo: null,
        remove_logo: false,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(update.url(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () =>
                form.setData((data) => ({
                    ...data,
                    logo: null,
                    remove_logo: false,
                })),
        });
    }

    return (
        <>
            <AppHead title="Branding" />
            <PageHeader
                title="Branding"
                description="White-label the whole app: name, logo, color and support contact."
            />

            {!savesForEveryone && (
                <Alert
                    tone="info"
                    title="Preview mode"
                    className="mb-6 max-w-5xl"
                    action={
                        brand.isPreview && (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() =>
                                    router.delete(resetBrandPreview.url(), {
                                        preserveScroll: true,
                                        onSuccess: () => form.reset(),
                                    })
                                }
                            >
                                Reset preview
                            </Button>
                        )
                    }
                >
                    Try your own brand. Changes are only visible to you, in this
                    browser session.
                </Alert>
            )}

            <div className="grid max-w-5xl gap-6 lg:grid-cols-5">
                <Card className="lg:col-span-3">
                    <CardHeader title="Brand settings" />
                    <form onSubmit={submit} className="grid gap-6 p-6">
                        <Field
                            label="Brand name"
                            htmlFor="brand_name"
                            error={form.errors.brand_name}
                        >
                            <Input
                                id="brand_name"
                                value={form.data.brand_name}
                                onChange={(event) =>
                                    form.setData(
                                        'brand_name',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                        </Field>

                        <Field
                            label="Logo"
                            htmlFor="logo"
                            error={form.errors.logo}
                        >
                            <LogoInput
                                id="logo"
                                currentUrl={brand.logoUrl}
                                file={form.data.logo}
                                removed={form.data.remove_logo}
                                onFileChange={(file) =>
                                    form.setData((data) => ({
                                        ...data,
                                        logo: file,
                                        remove_logo: false,
                                    }))
                                }
                                onRemove={() =>
                                    form.setData((data) => ({
                                        ...data,
                                        logo: null,
                                        remove_logo: true,
                                    }))
                                }
                            />
                        </Field>

                        <Field
                            label="Primary color"
                            htmlFor="primary_color"
                            error={form.errors.primary_color}
                        >
                            <div className="grid gap-3">
                                <ColorSwatches
                                    value={form.data.primary_color}
                                    onChange={(color) =>
                                        form.setData('primary_color', color)
                                    }
                                />
                                <ColorInput
                                    id="primary_color"
                                    value={form.data.primary_color}
                                    onChange={(color) =>
                                        form.setData('primary_color', color)
                                    }
                                    invalid={!!form.errors.primary_color}
                                />
                            </div>
                        </Field>

                        <Field
                            label="Support email"
                            htmlFor="support_email"
                            error={form.errors.support_email}
                            hint="Shown in error messages and the footer."
                        >
                            <Input
                                id="support_email"
                                type="email"
                                value={form.data.support_email}
                                onChange={(event) =>
                                    form.setData(
                                        'support_email',
                                        event.target.value,
                                    )
                                }
                                placeholder="support@yourcompany.com"
                            />
                        </Field>

                        <div className="flex justify-end">
                            <Button type="submit" loading={form.processing}>
                                {savesForEveryone
                                    ? 'Save branding'
                                    : 'Apply preview'}
                            </Button>
                        </div>
                    </form>
                </Card>

                <div className="lg:col-span-2">
                    <Card className="lg:sticky lg:top-10">
                        <CardHeader
                            title="Live preview"
                            description="Updates as you type."
                        />
                        <div className="p-6">
                            <BrandPreview
                                name={form.data.brand_name}
                                color={form.data.primary_color}
                            />
                        </div>
                    </Card>
                </div>
            </div>
        </>
    );
}
