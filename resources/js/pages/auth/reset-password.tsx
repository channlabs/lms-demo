import { Form, Head } from '@inertiajs/react';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Reset kata sandi" />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <FieldGroup>
                        <Field
                            data-invalid={Boolean(errors.email) || undefined}
                        >
                            <FieldLabel htmlFor="email">Email</FieldLabel>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                autoComplete="email"
                                value={email}
                                placeholder="email@example.com"
                                readOnly
                                aria-invalid={
                                    Boolean(errors.email) || undefined
                                }
                            />
                            <FieldError>{errors.email}</FieldError>
                        </Field>

                        <Field
                            data-invalid={Boolean(errors.password) || undefined}
                        >
                            <FieldLabel htmlFor="password">Kata sandi</FieldLabel>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder="Kata sandi"
                                passwordrules={passwordRules}
                                aria-invalid={
                                    Boolean(errors.password) || undefined
                                }
                            />
                            <FieldError>{errors.password}</FieldError>
                        </Field>

                        <Field
                            data-invalid={
                                Boolean(errors.password_confirmation) ||
                                undefined
                            }
                        >
                            <FieldLabel htmlFor="password_confirmation">
                                Konfirmasi kata sandi
                            </FieldLabel>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder="Konfirmasi kata sandi"
                                passwordrules={passwordRules}
                                aria-invalid={
                                    Boolean(errors.password_confirmation) ||
                                    undefined
                                }
                            />
                            <FieldError>
                                {errors.password_confirmation}
                            </FieldError>
                        </Field>

                        <Field>
                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                disabled={processing}
                                data-test="reset-password-button"
                            >
                                {processing && <Spinner />}
                                Reset kata sandi
                            </Button>
                        </Field>
                    </FieldGroup>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    title: 'Reset kata sandi',
    description: 'Silakan masukkan kata sandi baru Anda di bawah ini',
};
