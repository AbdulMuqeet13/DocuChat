import { usePage } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { BrandMark } from '@/components/brand-mark';
import { ButtonLink, buttonClasses } from '@/components/ui/button';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { dashboard, home } from '@/routes';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'You don’t have access to this page',
        description:
            'Your account isn’t allowed to do that. If you think this is a mistake, contact your administrator.',
    },
    404: {
        title: 'Page not found',
        description:
            'The page you’re looking for doesn’t exist or may have been deleted. Demo data is reset every night, so old links can stop working.',
    },
    429: {
        title: 'Slow down a little',
        description:
            'You’ve made a lot of requests in a short time. Please wait a minute and try again.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'We hit an unexpected error. It has been logged, and trying again in a moment usually works.',
    },
    503: {
        title: 'Back in a few minutes',
        description: 'We’re doing some maintenance. Please check back shortly.',
    },
};

export default function ErrorPage({ status }: { status: number }) {
    const { auth, brand } = usePage().props;
    const message = messages[status] ?? messages[500];

    useBrandTheme();

    return (
        <>
            <AppHead title={message.title} />
            <div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-brand-soft to-slate-50 px-6 text-center">
                <BrandMark />
                <p className="mt-10 text-sm font-semibold text-brand">
                    Error {status}
                </p>
                <h1 className="mt-2 text-3xl font-semibold tracking-tight text-slate-900">
                    {message.title}
                </h1>
                <p className="mt-3 max-w-md text-slate-600">
                    {message.description}
                </p>
                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    <ButtonLink href={auth.user ? dashboard() : home()}>
                        {auth.user
                            ? 'Back to your workspaces'
                            : 'Go to homepage'}
                    </ButtonLink>
                    <button
                        type="button"
                        onClick={() => window.history.back()}
                        className={buttonClasses('secondary')}
                    >
                        Go back
                    </button>
                </div>
                {brand.supportEmail && (
                    <p className="mt-8 text-sm text-slate-500">
                        Need help?{' '}
                        <a
                            href={`mailto:${brand.supportEmail}`}
                            className="font-medium text-brand hover:text-brand-strong"
                        >
                            {brand.supportEmail}
                        </a>
                    </p>
                )}
            </div>
        </>
    );
}
