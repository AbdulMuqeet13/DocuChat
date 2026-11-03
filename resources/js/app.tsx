import { createInertiaApp } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';

void createInertiaApp({
    layout: (name) => {
        if (name === 'welcome' || name.startsWith('errors/')) {
            return null;
        }

        return name.startsWith('auth/') ? AuthLayout : AppLayout;
    },
    progress: {
        color: 'var(--brand)',
    },
});
