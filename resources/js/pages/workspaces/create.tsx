import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { AppHead } from '@/components/app-head';
import { ColorSwatches, PRESET_COLORS } from '@/components/color-swatches';
import { PageHeader } from '@/components/page-header';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { Alert } from '@/components/ui/alert';
import { Button, ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ColorInput } from '@/components/ui/color-input';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { index, store } from '@/routes/workspaces';
import type { Permission } from '@/types';

export default function CreateWorkspace({
    isFirstWorkspace,
    createPermission,
}: {
    isFirstWorkspace: boolean;
    createPermission: Permission;
}) {
    const [name, setName] = useState('');
    const [color, setColor] = useState(PRESET_COLORS[0]);

    return (
        <>
            <AppHead title="New workspace" />
            <PageHeader
                title={
                    isFirstWorkspace
                        ? 'Create your first workspace'
                        : 'New workspace'
                }
                description="A workspace represents one business, for example a law firm or a clinic. You can change everything later."
            />

            {!createPermission.allowed ? (
                <Alert
                    tone="info"
                    title="Workspace limit reached"
                    action={
                        <ButtonLink
                            href={index()}
                            variant="secondary"
                            size="sm"
                        >
                            View workspaces
                        </ButtonLink>
                    }
                >
                    {createPermission.message}
                </Alert>
            ) : (
                <Card className="max-w-2xl">
                    <Form
                        {...store.form()}
                        transform={(data) => ({ ...data, brand_color: color })}
                        className="grid gap-6 p-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    label="Business name"
                                    htmlFor="name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        placeholder="Northwind Legal"
                                        value={name}
                                        onChange={(event) =>
                                            setName(event.target.value)
                                        }
                                        autoFocus
                                        required
                                        aria-invalid={
                                            !!errors.name || undefined
                                        }
                                    />
                                </Field>

                                <Field
                                    label="Brand color"
                                    htmlFor="brand_color"
                                    error={errors.brand_color}
                                    hint="Used for the website chat widget."
                                >
                                    <div className="grid gap-3">
                                        <ColorSwatches
                                            value={color}
                                            onChange={setColor}
                                        />
                                        <ColorInput
                                            id="brand_color"
                                            value={color}
                                            onChange={setColor}
                                            invalid={!!errors.brand_color}
                                        />
                                    </div>
                                </Field>

                                <div className="flex items-center gap-3 rounded-lg bg-slate-50 p-4">
                                    <WorkspaceAvatar
                                        workspace={{
                                            name: name || '?',
                                            brand_color: color,
                                            logo_url: null,
                                        }}
                                        className="size-10"
                                    />
                                    <div className="text-sm">
                                        <p className="font-medium text-slate-900">
                                            {name || 'Your business'}
                                        </p>
                                        <p className="text-slate-500">
                                            {(name || 'Your business') +
                                                ' Assistant'}
                                        </p>
                                    </div>
                                </div>

                                <div className="flex justify-end gap-3">
                                    {!isFirstWorkspace && (
                                        <ButtonLink
                                            href={index()}
                                            variant="ghost"
                                        >
                                            Cancel
                                        </ButtonLink>
                                    )}
                                    <Button type="submit" loading={processing}>
                                        Create workspace
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </Card>
            )}
        </>
    );
}
