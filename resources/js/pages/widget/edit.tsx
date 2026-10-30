import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { AppHead } from '@/components/app-head';
import { CheckIcon, CodeIcon, EyeIcon } from '@/components/icons';
import { PageHeader } from '@/components/page-header';
import { Alert } from '@/components/ui/alert';
import { Button, buttonClasses } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { Textarea } from '@/components/ui/input';
import { update } from '@/routes/workspaces/widget';
import type { Workspace } from '@/types';

type WidgetSettingsProps = {
    workspace: Workspace;
    embedCode: string;
    previewUrl: string;
    appHost: string;
    widgetConversationCount: number;
};

function CopyButton({ text }: { text: string }) {
    const [copied, setCopied] = useState(false);

    return (
        <Button
            variant="secondary"
            size="sm"
            icon={copied ? <CheckIcon className="size-4" /> : undefined}
            onClick={async () => {
                await navigator.clipboard.writeText(text);
                setCopied(true);
                window.setTimeout(() => setCopied(false), 2000);
            }}
        >
            {copied ? 'Copied' : 'Copy code'}
        </Button>
    );
}

export default function WidgetSettings({
    workspace,
    embedCode,
    previewUrl,
    appHost,
    widgetConversationCount,
}: WidgetSettingsProps) {
    return (
        <>
            <AppHead title={`Website widget · ${workspace.name}`} />
            <PageHeader
                title="Website widget"
                description={`Add ${workspace.assistant_name} to any website as a floating chat bubble in ${workspace.name}'s brand color.`}
                actions={
                    <a
                        href={previewUrl}
                        target="_blank"
                        rel="noreferrer"
                        className={buttonClasses('primary')}
                    >
                        <EyeIcon className="size-4" />
                        Preview on a sample website
                    </a>
                }
            />

            <div className="grid gap-6 lg:grid-cols-5">
                <div className="grid content-start gap-6 lg:col-span-3">
                    <Card>
                        <CardHeader
                            title="1. Copy the embed code"
                            description="Paste it just before </body> on every page where the chat should appear."
                            actions={<CopyButton text={embedCode} />}
                        />
                        <div className="p-6">
                            <pre className="overflow-x-auto rounded-lg bg-slate-900 p-4 text-sm text-slate-100">
                                <code>{embedCode}</code>
                            </pre>
                            <p className="mt-3 text-xs text-slate-500">
                                Works with any site builder that allows custom
                                code (WordPress, Webflow, Shopify, plain HTML).
                            </p>
                        </div>
                    </Card>

                    <Card>
                        <CardHeader
                            title="2. Allow your websites"
                            description="The widget only loads on these domains. One per line; *.example.com covers all subdomains."
                        />
                        <Form
                            {...update.form(workspace.id)}
                            options={{ preserveScroll: true }}
                            className="grid gap-4 p-6"
                        >
                            {({ errors, processing }) => (
                                <>
                                    {workspace.allowed_domains.length === 0 && (
                                        <Alert tone="warning">
                                            No websites are allowed yet, so the
                                            widget only works in the preview on{' '}
                                            {appHost}.
                                        </Alert>
                                    )}
                                    <Textarea
                                        name="domains"
                                        rows={5}
                                        defaultValue={workspace.allowed_domains.join(
                                            '\n',
                                        )}
                                        placeholder={
                                            'www.northwind-legal.com\n*.northwind-legal.com'
                                        }
                                        aria-label="Allowed domains"
                                        aria-invalid={
                                            !!errors.domains || undefined
                                        }
                                        className="font-mono"
                                    />
                                    {errors.domains && (
                                        <p
                                            className="text-sm text-red-600"
                                            role="alert"
                                        >
                                            {errors.domains}
                                        </p>
                                    )}
                                    <div className="flex justify-end">
                                        <Button
                                            type="submit"
                                            loading={processing}
                                        >
                                            Save websites
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </Card>
                </div>

                <div className="grid content-start gap-6 lg:col-span-2">
                    <Card className="overflow-hidden">
                        <CardHeader
                            title="Live preview"
                            description="The real widget on a fictional homepage."
                        />
                        <iframe
                            src={previewUrl}
                            title="Widget preview"
                            className="h-[520px] w-full border-0 bg-white"
                        />
                    </Card>
                    <Card className="flex items-center gap-4 p-5">
                        <span className="flex size-10 items-center justify-center rounded-lg bg-brand-soft text-brand">
                            <CodeIcon />
                        </span>
                        <div className="text-sm">
                            <p className="font-medium text-slate-900">
                                {widgetConversationCount} website{' '}
                                {widgetConversationCount === 1
                                    ? 'conversation'
                                    : 'conversations'}
                            </p>
                            <p className="text-slate-500">
                                Branding comes from this workspace's settings.
                            </p>
                        </div>
                    </Card>
                </div>
            </div>
        </>
    );
}
