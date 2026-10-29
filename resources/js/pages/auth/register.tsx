import { Form, Link } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { login } from '@/routes';
import { store } from '@/routes/register';

export default function Register() {
    return (
        <>
            <AppHead title="Create account" />
            <h1 className="text-xl font-semibold text-slate-900">
                Create your account
            </h1>
            <p className="mt-1 text-sm text-slate-500">
                Set up an AI assistant for your documents in minutes.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password', 'password_confirmation']}
                className="mt-6 grid gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" htmlFor="name" error={errors.name}>
                            <Input
                                id="name"
                                name="name"
                                autoComplete="name"
                                autoFocus
                                required
                                aria-invalid={!!errors.name || undefined}
                            />
                        </Field>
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
                                autoComplete="new-password"
                                required
                                aria-invalid={!!errors.password || undefined}
                            />
                        </Field>
                        <Field
                            label="Confirm password"
                            htmlFor="password_confirmation"
                            error={errors.password_confirmation}
                        >
                            <Input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                        </Field>
                        <Button type="submit" loading={processing}>
                            Create account
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-slate-500">
                Already have an account?{' '}
                <Link
                    href={login()}
                    className="font-medium text-brand hover:text-brand-strong"
                >
                    Log in
                </Link>
            </p>
        </>
    );
}
