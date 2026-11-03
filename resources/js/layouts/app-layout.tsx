import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { DemoBanner } from '@/components/demo-banner';
import {
    ChartIcon,
    ChatIcon,
    CloseIcon,
    CodeIcon,
    DocumentIcon,
    DollarIcon,
    GridIcon,
    HomeIcon,
    LogoutIcon,
    MenuIcon,
    PaletteIcon,
    SettingsIcon,
    UserIcon,
} from '@/components/icons';
import { Toaster } from '@/components/toaster';
import { WorkspaceSwitcher } from '@/components/workspace-switcher';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { aiUsage } from '@/routes/admin';
import { edit as editBranding } from '@/routes/branding';
import { destroy as resetBrandPreview } from '@/routes/branding/preview';
import { edit as editProfile } from '@/routes/profile';
import { edit as editWorkspace, index, show } from '@/routes/workspaces';
import { index as chatIndex } from '@/routes/workspaces/chat';
import { index as documentsIndex } from '@/routes/workspaces/documents';
import { show as insightsShow } from '@/routes/workspaces/insights';
import { edit as widgetEdit } from '@/routes/workspaces/widget';

type NavItem = {
    label: string;
    href: string;
    icon: ReactNode;
    exact?: boolean;
};

function isActive(currentUrl: string, item: NavItem): boolean {
    const path = currentUrl.split('?')[0];

    return item.exact ? path === item.href : path.startsWith(item.href);
}

function NavSection({
    title,
    items,
    currentUrl,
}: {
    title?: string;
    items: NavItem[];
    currentUrl: string;
}) {
    return (
        <div>
            {title && (
                <p className="px-3 pb-2 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                    {title}
                </p>
            )}
            <ul className="grid gap-0.5">
                {items.map((item) => {
                    const active = isActive(currentUrl, item);

                    return (
                        <li key={item.href}>
                            <Link
                                href={item.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    active
                                        ? 'bg-brand-soft text-brand-strong'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                )}
                            >
                                <span
                                    className={cn(
                                        active
                                            ? 'text-brand'
                                            : 'text-slate-400',
                                    )}
                                >
                                    {item.icon}
                                </span>
                                {item.label}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
    const page = usePage();
    const { auth, currentWorkspaceId } = page.props;
    const url = page.url;

    const workspaceItems: NavItem[] = currentWorkspaceId
        ? [
              {
                  label: 'Overview',
                  href: show.url(currentWorkspaceId),
                  icon: <HomeIcon />,
                  exact: true,
              },
              {
                  label: 'Documents',
                  href: documentsIndex.url(currentWorkspaceId),
                  icon: <DocumentIcon />,
              },
              {
                  label: 'Chat',
                  href: chatIndex.url(currentWorkspaceId),
                  icon: <ChatIcon />,
              },
              {
                  label: 'Widget',
                  href: widgetEdit.url(currentWorkspaceId),
                  icon: <CodeIcon />,
              },
              {
                  label: 'Insights',
                  href: insightsShow.url(currentWorkspaceId),
                  icon: <ChartIcon />,
              },
              {
                  label: 'Settings',
                  href: editWorkspace.url(currentWorkspaceId),
                  icon: <SettingsIcon />,
              },
          ]
        : [];

    const accountItems: NavItem[] = [
        {
            label: 'All workspaces',
            href: index.url(),
            icon: <GridIcon />,
            exact: true,
        },
        ...(auth.can.manageBranding
            ? [
                  {
                      label: 'Branding',
                      href: editBranding.url(),
                      icon: <PaletteIcon />,
                  },
              ]
            : []),
        ...(auth.can.viewAiUsage
            ? [
                  {
                      label: 'AI usage',
                      href: aiUsage.url(),
                      icon: <DollarIcon />,
                  },
              ]
            : []),
        { label: 'Profile', href: editProfile.url(), icon: <UserIcon /> },
    ];

    return (
        <div
            className="flex h-full flex-col gap-6 px-4 py-5"
            onClickCapture={(event) => {
                if ((event.target as HTMLElement).closest('a')) {
                    onNavigate?.();
                }
            }}
        >
            <Link href={index()} className="px-2">
                <BrandMark />
            </Link>

            <WorkspaceSwitcher />

            <nav className="flex flex-1 flex-col gap-6 overflow-y-auto">
                {workspaceItems.length > 0 && (
                    <NavSection items={workspaceItems} currentUrl={url} />
                )}
                <NavSection
                    title="Account"
                    items={accountItems}
                    currentUrl={url}
                />
            </nav>

            {auth.user && (
                <div className="flex items-center gap-3 border-t border-slate-200 pt-4">
                    <span className="flex size-9 items-center justify-center rounded-full bg-slate-200 text-sm font-semibold text-slate-600">
                        {auth.user.name.charAt(0).toUpperCase()}
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-slate-900">
                            {auth.user.name}
                        </p>
                        <p className="truncate text-xs text-slate-500">
                            {auth.user.email}
                        </p>
                    </div>
                    <Link
                        href={logout()}
                        as="button"
                        aria-label="Log out"
                        title="Log out"
                        className="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                        <LogoutIcon className="size-5" />
                    </Link>
                </div>
            )}
        </div>
    );
}

function BrandPreviewBanner() {
    return (
        <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-slate-900 px-4 py-2 text-center text-sm text-white">
            <span>
                You are previewing custom branding. Only you can see it.
            </span>
            <button
                type="button"
                onClick={() =>
                    router.delete(resetBrandPreview.url(), {
                        preserveScroll: true,
                    })
                }
                className="font-semibold underline underline-offset-2 hover:text-slate-200"
            >
                Reset to default
            </button>
        </div>
    );
}

export default function AppLayout({ children }: { children: ReactNode }) {
    const { brand } = usePage().props;
    const [mobileNavOpen, setMobileNavOpen] = useState(false);

    useBrandTheme();

    useEffect(() => {
        document.body.style.overflow = mobileNavOpen ? 'hidden' : '';
    }, [mobileNavOpen]);

    return (
        <div className="min-h-screen">
            {/* Desktop sidebar */}
            <aside className="fixed inset-y-0 left-0 hidden w-72 border-r border-slate-200 bg-slate-50/80 backdrop-blur lg:block">
                <Sidebar />
            </aside>

            {/* Mobile top bar + drawer */}
            <header className="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur lg:hidden">
                <BrandMark />
                <button
                    type="button"
                    onClick={() => setMobileNavOpen(true)}
                    aria-label="Open navigation"
                    className="rounded-md p-2 text-slate-600 hover:bg-slate-100"
                >
                    <MenuIcon />
                </button>
            </header>

            {mobileNavOpen && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div
                        className="absolute inset-0 bg-slate-900/40"
                        onClick={() => setMobileNavOpen(false)}
                    />
                    <aside className="absolute inset-y-0 left-0 w-72 max-w-[85vw] bg-slate-50 shadow-xl">
                        <button
                            type="button"
                            onClick={() => setMobileNavOpen(false)}
                            aria-label="Close navigation"
                            className="absolute top-4 right-3 rounded-md p-1.5 text-slate-500 hover:bg-slate-200"
                        >
                            <CloseIcon className="size-5" />
                        </button>
                        <Sidebar onNavigate={() => setMobileNavOpen(false)} />
                    </aside>
                </div>
            )}

            <main className="lg:pl-72">
                <DemoBanner />
                {brand.isPreview && <BrandPreviewBanner />}
                <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
                    {children}
                </div>
            </main>

            <Toaster />
        </div>
    );
}
