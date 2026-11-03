import { Link, usePage } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { BrandMark } from '@/components/brand-mark';
import {
    ChartIcon,
    ChatIcon,
    CodeIcon,
    DocumentIcon,
    GridIcon,
    SparklesIcon,
} from '@/components/icons';
import { ButtonLink, buttonClasses } from '@/components/ui/button';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { dashboard, login, register } from '@/routes';
import { store as startDemo } from '@/routes/demo';

const features = [
    {
        title: 'Answers from your documents',
        description:
            'Upload PDFs, Word files, text or web pages. The assistant answers only from that content.',
        icon: DocumentIcon,
    },
    {
        title: 'Citations you can check',
        description:
            'Every answer links to the exact passage and page it came from.',
        icon: SparklesIcon,
    },
    {
        title: 'One-line website widget',
        description:
            'Add a branded chat bubble to any website with a single script tag.',
        icon: CodeIcon,
    },
    {
        title: 'One workspace per client',
        description:
            'Run separate assistants for many businesses from one account.',
        icon: GridIcon,
    },
    {
        title: 'Honest when it does not know',
        description:
            'Unanswered questions are collected so you can fill the gaps.',
        icon: ChatIcon,
    },
    {
        title: 'Insights that show value',
        description:
            'See what customers ask, what is missing and how answers are rated.',
        icon: ChartIcon,
    },
];

export default function Welcome() {
    const { auth, brand, demo } = usePage().props;

    useBrandTheme();

    return (
        <>
            <AppHead title="AI answers from your own documents" />
            <div className="min-h-screen bg-white">
                <header className="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
                    <BrandMark />
                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <ButtonLink href={dashboard()}>
                                Open dashboard
                            </ButtonLink>
                        ) : (
                            <>
                                <ButtonLink href={login()} variant="ghost">
                                    Log in
                                </ButtonLink>
                                <ButtonLink href={register()}>
                                    Get started
                                </ButtonLink>
                            </>
                        )}
                    </nav>
                </header>

                <section className="relative overflow-hidden">
                    <div className="absolute inset-x-0 top-0 -z-10 h-[32rem] bg-gradient-to-b from-brand-soft to-white" />
                    <div className="mx-auto max-w-4xl px-6 pt-16 pb-20 text-center sm:pt-24">
                        <span className="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-brand-strong shadow-sm ring-1 ring-brand/20">
                            <SparklesIcon className="size-4 text-brand" />
                            AI assistant for your business
                        </span>
                        <h1 className="mt-6 text-4xl font-semibold tracking-tight text-slate-900 sm:text-6xl">
                            Answers from your own documents, with citations.
                        </h1>
                        <p className="mx-auto mt-6 max-w-2xl text-lg text-slate-600">
                            {brand.name} turns your policies, guides and FAQs
                            into an assistant your team and customers can trust,
                            and puts it on any website.
                        </p>
                        <div className="mt-10 flex flex-wrap items-center justify-center gap-3">
                            {demo.enabled && !auth.user && (
                                <Link
                                    href={startDemo()}
                                    as="button"
                                    className={buttonClasses(
                                        'primary',
                                        'md',
                                        'h-12 px-6 text-base',
                                    )}
                                >
                                    <SparklesIcon className="size-5" />
                                    Try the live demo
                                </Link>
                            )}
                            <ButtonLink
                                href={auth.user ? dashboard() : register()}
                                variant={
                                    demo.enabled && !auth.user
                                        ? 'secondary'
                                        : 'primary'
                                }
                                className="h-12 px-6 text-base"
                            >
                                {auth.user
                                    ? 'Go to your workspaces'
                                    : 'Create a free account'}
                            </ButtonLink>
                        </div>
                        {demo.enabled && !auth.user && (
                            <p className="mt-4 text-sm text-slate-500">
                                No sign-up needed. You get a private copy with
                                two sample businesses, reset nightly.
                            </p>
                        )}
                    </div>
                </section>

                <section className="mx-auto max-w-6xl px-6 pb-24">
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {features.map(({ title, description, icon: Icon }) => (
                            <div
                                key={title}
                                className="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200"
                            >
                                <span className="flex size-10 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                    <Icon />
                                </span>
                                <h3 className="mt-4 font-semibold text-slate-900">
                                    {title}
                                </h3>
                                <p className="mt-2 text-sm text-slate-600">
                                    {description}
                                </p>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="border-t border-slate-100">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-8 text-sm text-slate-500">
                        <span>
                            © {new Date().getFullYear()} {brand.name}
                        </span>
                        {brand.supportEmail && (
                            <a
                                href={`mailto:${brand.supportEmail}`}
                                className="hover:text-slate-700"
                            >
                                {brand.supportEmail}
                            </a>
                        )}
                    </div>
                </footer>
            </div>
        </>
    );
}
