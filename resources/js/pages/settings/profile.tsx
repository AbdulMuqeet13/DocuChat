import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { AppHead } from '@/components/app-head';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { update as updatePassword } from '@/routes/user-password';
import { update as updateProfile } from '@/routes/user-profile-information';

function ProfileInformationForm() {
    const { auth } = usePage().props;
    const form = useForm({
        name: auth.user?.name ?? '',
        email: auth.user?.email ?? '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(updateProfile.url(), {
            errorBag: 'updateProfileInformation',
            preserveScroll: true,
        });
    }

    return (
        <Card>
            <CardHeader
                title="Profile"
                description="Your name and the email you log in with."
            />
            <form onSubmit={submit} className="grid gap-5 p-6">
                <Field label="Name" htmlFor="name" error={form.errors.name}>
                    <Input
                        id="name"
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        autoComplete="name"
                        required
                    />
                </Field>
                <Field label="Email" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        value={form.data.email}
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                        autoComplete="email"
                        required
                    />
                </Field>
                <div className="flex items-center justify-end gap-3">
                    {form.recentlySuccessful && (
                        <span className="text-sm text-slate-500">Saved.</span>
                    )}
                    <Button type="submit" loading={form.processing}>
                        Save
                    </Button>
                </div>
            </form>
        </Card>
    );
}

function PasswordForm() {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(updatePassword.url(), {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: () => form.reset('password', 'password_confirmation'),
        });
    }

    return (
        <Card>
            <CardHeader
                title="Password"
                description="Use a long, unique password."
            />
            <form onSubmit={submit} className="grid gap-5 p-6">
                <Field
                    label="Current password"
                    htmlFor="current_password"
                    error={form.errors.current_password}
                >
                    <Input
                        id="current_password"
                        type="password"
                        value={form.data.current_password}
                        onChange={(event) =>
                            form.setData('current_password', event.target.value)
                        }
                        autoComplete="current-password"
                        required
                    />
                </Field>
                <Field
                    label="New password"
                    htmlFor="password"
                    error={form.errors.password}
                >
                    <Input
                        id="password"
                        type="password"
                        value={form.data.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                        autoComplete="new-password"
                        required
                    />
                </Field>
                <Field
                    label="Confirm new password"
                    htmlFor="password_confirmation"
                    error={form.errors.password_confirmation}
                >
                    <Input
                        id="password_confirmation"
                        type="password"
                        value={form.data.password_confirmation}
                        onChange={(event) =>
                            form.setData(
                                'password_confirmation',
                                event.target.value,
                            )
                        }
                        autoComplete="new-password"
                        required
                    />
                </Field>
                <div className="flex items-center justify-end gap-3">
                    {form.recentlySuccessful && (
                        <span className="text-sm text-slate-500">
                            Password updated.
                        </span>
                    )}
                    <Button type="submit" loading={form.processing}>
                        Update password
                    </Button>
                </div>
            </form>
        </Card>
    );
}

export default function Profile() {
    return (
        <>
            <AppHead title="Profile" />
            <PageHeader title="Profile" description="Manage your account." />
            <div className="grid max-w-3xl gap-6">
                <ProfileInformationForm />
                <PasswordForm />
            </div>
        </>
    );
}
