import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { Toaster } from '@/components/toaster';
import { useBrandTheme } from '@/hooks/use-brand-theme';
import { home } from '@/routes';

export default function AuthLayout({ children }: { children: ReactNode }) {
    useBrandTheme();

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-brand-soft to-slate-50 px-4 py-12">
            <Link href={home()} className="mb-8">
                <BrandMark className="[&>span:last-child]:text-xl" />
            </Link>
            <div className="w-full max-w-md rounded-2xl bg-white p-8 shadow-lg ring-1 ring-slate-200">
                {children}
            </div>
            <Toaster />
        </div>
    );
}
