import { Form, Link, usePage } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword() {
    const { status } = usePage().props;

    return (
        <>
            <AppHead title="Forgot password" />
            <h1 className="text-xl font-semibold text-slate-900">
                Reset your password
            </h1>
            <p className="mt-1 text-sm text-slate-500">
                Enter your email and we will send you a reset link.
            </p>

            {status && (
                <Alert tone="success" className="mt-6">
                    {status}
                </Alert>
            )}

            <Form {...email.form()} className="mt-6 grid gap-5">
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
                        <Button type="submit" loading={processing}>
                            Email reset link
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-slate-500">
                Remembered it?{' '}
                <Link
                    href={login()}
                    className="font-medium text-brand hover:text-brand-strong"
                >
                    Back to log in
                </Link>
            </p>
        </>
    );
}
