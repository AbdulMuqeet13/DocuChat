import { Form, Link, usePage } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { Alert } from '@/components/ui/alert';
import { Button, buttonClasses } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { register } from '@/routes';
import { store as startDemo } from '@/routes/demo';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login() {
    const { status, demo } = usePage().props;

    return (
        <>
            <AppHead title="Log in" />
            <h1 className="text-xl font-semibold text-slate-900">
                Welcome back
            </h1>
            <p className="mt-1 text-sm text-slate-500">
                Log in to manage your assistants.
            </p>

            {status && (
                <Alert tone="success" className="mt-6">
                    {status}
                </Alert>
            )}

            <Form
                {...store.form()}
                resetOnError={['password']}
                className="mt-6 grid gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="email"
                                autoFocus
                                required
                                aria-invalid={!!errors.email || undefined}
                            />
                        </Field>
                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                aria-invalid={!!errors.password || undefined}
                            />
                        </Field>
                        <div className="flex items-center justify-between">
                            <label className="flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    className="size-4 rounded border-slate-300 accent-brand"
                                />
                                Remember me
                            </label>
                            <Link
                                href={request()}
                                className="text-sm font-medium text-brand hover:text-brand-strong"
                            >
                                Forgot password?
                            </Link>
                        </div>
                        <Button type="submit" loading={processing}>
                            Log in
                        </Button>
                    </>
                )}
            </Form>

            {demo.enabled && (
                <div className="mt-6 rounded-lg bg-brand-soft p-4 text-center">
                    <p className="text-sm text-slate-700">
                        Just exploring? Skip sign-up and get a private demo
                        copy.
                    </p>
                    <Link
                        href={startDemo()}
                        as="button"
                        className={buttonClasses('primary', 'sm', 'mt-3')}
                    >
                        Try the live demo
                    </Link>
                </div>
            )}

            <p className="mt-6 text-center text-sm text-slate-500">
                New here?{' '}
                <Link
                    href={register()}
                    className="font-medium text-brand hover:text-brand-strong"
                >
                    Create an account
                </Link>
            </p>
        </>
    );
}
