import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { AppHead } from '@/components/app-head';
import { StarterQuestionsForm } from '@/components/chat/starter-questions-form';
import { ColorSwatches } from '@/components/color-swatches';
import { TrashIcon } from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { ColorInput } from '@/components/ui/color-input';
import { Dialog } from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input, Textarea } from '@/components/ui/input';
import { LogoInput } from '@/components/ui/logo-input';
import { destroy, update } from '@/routes/workspaces';
import type { Workspace } from '@/types';

type WorkspaceForm = {
    name: string;
    brand_color: string;
    assistant_name: string;
    welcome_message: string;
    logo: File | null;
    remove_logo: boolean;
};

export default function EditWorkspace({
    workspace,
    starterQuestions,
    maxStarterQuestions,
}: {
    workspace: Workspace;
    starterQuestions: string[];
    maxStarterQuestions: number;
}) {
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const form = useForm<WorkspaceForm>({
        name: workspace.name,
        brand_color: workspace.brand_color,
        assistant_name: workspace.assistant_name,
        welcome_message: workspace.welcome_message,
        logo: null,
        remove_logo: false,
    });

    function submit(event: FormEvent) {
        event.preventDefault();

        // File uploads must be sent as POST with method spoofing.
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(update.url(workspace.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.setData((data) => ({ ...data, logo: null })),
        });
    }

    function deleteWorkspace() {
        router.delete(destroy.url(workspace.id), {
            onStart: () => setDeleting(true),
            onFinish: () => setDeleting(false),
        });
    }

    return (
        <>
            <AppHead title={`${workspace.name} settings`} />
            <PageHeader
                title="Workspace settings"
                description="Name, branding and the assistant's personality for this business."
            />

            <div className="grid max-w-3xl gap-6">
                <Card>
                    <CardHeader
                        title="Branding & assistant"
                        description="Shown in the chat console and the website widget."
                    />
                    <form onSubmit={submit} className="grid gap-6 p-6">
                        <Field
                            label="Business name"
                            htmlFor="name"
                            error={form.errors.name}
                        >
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                required
                                aria-invalid={!!form.errors.name || undefined}
                            />
                        </Field>

                        <Field
                            label="Logo"
                            htmlFor="logo"
                            error={form.errors.logo}
                        >
                            <LogoInput
                                id="logo"
                                currentUrl={workspace.logo_url}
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
                            label="Brand color"
                            htmlFor="brand_color"
                            error={form.errors.brand_color}
                        >
                            <div className="grid gap-3">
                                <ColorSwatches
                                    value={form.data.brand_color}
                                    onChange={(color) =>
                                        form.setData('brand_color', color)
                                    }
                                />
                                <ColorInput
                                    id="brand_color"
                                    value={form.data.brand_color}
                                    onChange={(color) =>
                                        form.setData('brand_color', color)
                                    }
                                    invalid={!!form.errors.brand_color}
                                />
                            </div>
                        </Field>

                        <Field
                            label="Assistant name"
                            htmlFor="assistant_name"
                            error={form.errors.assistant_name}
                        >
                            <Input
                                id="assistant_name"
                                value={form.data.assistant_name}
                                onChange={(event) =>
                                    form.setData(
                                        'assistant_name',
                                        event.target.value,
                                    )
                                }
                                required
                                aria-invalid={
                                    !!form.errors.assistant_name || undefined
                                }
                            />
                        </Field>

                        <Field
                            label="Welcome message"
                            htmlFor="welcome_message"
                            error={form.errors.welcome_message}
                            hint="The first message visitors see when they open the chat."
                        >
                            <Textarea
                                id="welcome_message"
                                rows={3}
                                maxLength={500}
                                value={form.data.welcome_message}
                                onChange={(event) =>
                                    form.setData(
                                        'welcome_message',
                                        event.target.value,
                                    )
                                }
                                required
                                aria-invalid={
                                    !!form.errors.welcome_message || undefined
                                }
                            />
                        </Field>

                        <div className="flex items-center justify-end gap-3">
                            {form.recentlySuccessful && (
                                <span className="text-sm text-slate-500">
                                    Saved.
                                </span>
                            )}
                            <Button
                                type="submit"
                                loading={form.processing}
                                disabled={!form.isDirty}
                            >
                                Save changes
                            </Button>
                        </div>
                    </form>
                </Card>

                <StarterQuestionsForm
                    workspaceId={workspace.id}
                    questions={starterQuestions}
                    max={maxStarterQuestions}
                />

                <Card className="ring-red-200">
                    <CardHeader
                        title="Delete workspace"
                        description="Permanently removes this workspace, its documents, conversations and widget."
                        actions={
                            <Button
                                variant="danger"
                                icon={<TrashIcon className="size-4" />}
                                onClick={() => setConfirmingDelete(true)}
                            >
                                Delete
                            </Button>
                        }
                    />
                </Card>
            </div>

            <Dialog
                open={confirmingDelete}
                onClose={() => setConfirmingDelete(false)}
                title={`Delete ${workspace.name}?`}
                description="This cannot be undone. The website widget for this workspace will stop working immediately."
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setConfirmingDelete(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="danger"
                            loading={deleting}
                            onClick={deleteWorkspace}
                        >
                            Delete workspace
                        </Button>
                    </>
                }
            />
        </>
    );
}
