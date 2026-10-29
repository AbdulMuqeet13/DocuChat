import { Form } from '@inertiajs/react';
import { AppHead } from '@/components/app-head';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/password';

export default function ResetPassword({
    email,
    token,
}: {
    email: string;
    token: string;
}) {
    return (
        <>
            <AppHead title="Choose a new password" />
            <h1 className="text-xl font-semibold text-slate-900">
                Choose a new password
            </h1>

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnError={['password', 'password_confirmation']}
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
                                type="email"
                                value={email}
                                readOnly
                                disabled
                            />
                        </Field>
                        <Field
                            label="New password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                autoFocus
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
                            Reset password
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}
