import { Form, Head } from '@inertiajs/react';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
};

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title="Daftar" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <FieldGroup>
                            <Field
                                data-invalid={Boolean(errors.name) || undefined}
                            >
                                <FieldLabel htmlFor="name">Nama</FieldLabel>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Nama lengkap"
                                    aria-invalid={
                                        Boolean(errors.name) || undefined
                                    }
                                />
                                <FieldError>{errors.name}</FieldError>
                            </Field>

                            <Field
                                data-invalid={
                                    Boolean(errors.email) || undefined
                                }
                            >
                                <FieldLabel htmlFor="email">
                                    Alamat email
                                </FieldLabel>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                    aria-invalid={
                                        Boolean(errors.email) || undefined
                                    }
                                />
                                <FieldError>{errors.email}</FieldError>
                            </Field>

                            <Field
                                data-invalid={
                                    Boolean(errors.password) || undefined
                                }
                            >
                                <FieldLabel htmlFor="password">
                                    Kata sandi
                                </FieldLabel>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    name="password"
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
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password_confirmation"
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
                                    className="mt-2 w-full"
                                    tabIndex={5}
                                    data-test="register-user-button"
                                >
                                    {processing && <Spinner />}
                                    Buat akun
                                </Button>
                            </Field>
                        </FieldGroup>

                        <div className="text-center text-sm text-muted-foreground">
                            Sudah punya akun?{' '}
                            <TextLink href={login()} tabIndex={6}>
                                Masuk
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Buat akun baru',
    description: 'Masukkan data Anda di bawah ini untuk membuat akun',
};
