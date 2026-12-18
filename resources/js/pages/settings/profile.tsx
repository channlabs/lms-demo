import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Pengaturan profil" />

            <h1 className="sr-only">Pengaturan profil</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profil"
                    description="Perbarui nama dan alamat email Anda"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                >
                    {({ processing, errors }) => (
                        <FieldGroup>
                            {auth.user.participant_id && (
                                <Field>
                                    <FieldLabel htmlFor="participant_id">ID Peserta (Login)</FieldLabel>
                                    <Input
                                        id="participant_id"
                                        defaultValue={auth.user.participant_id}
                                        readOnly
                                        disabled
                                        className="font-mono bg-muted font-bold text-primary"
                                    />
                                    <FieldDescription>
                                        Gunakan ID ini sebagai username untuk masuk ke akun Anda.
                                    </FieldDescription>
                                </Field>
                            )}

                            <Field
                                data-invalid={Boolean(errors.name) || undefined}
                            >
                                <FieldLabel htmlFor="name">Nama</FieldLabel>
                                <Input
                                    id="name"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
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
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Alamat email"
                                    aria-invalid={
                                        Boolean(errors.email) || undefined
                                    }
                                />
                                {mustVerifyEmail &&
                                    auth.user.email_verified_at === null && (
                                        <FieldDescription>
                                            Alamat email Anda belum diverifikasi.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Klik di sini untuk mengirim ulang
                                                email verifikasi.
                                            </Link>
                                        </FieldDescription>
                                    )}
                                <FieldError>{errors.email}</FieldError>
                                {status === 'verification-link-sent' && (
                                    <div className="text-sm font-medium text-green-600">
                                        Tautan verifikasi baru telah dikirim ke
                                        alamat email Anda.
                                    </div>
                                )}
                            </Field>

                            <Field orientation="horizontal">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Simpan
                                </Button>
                            </Field>
                        </FieldGroup>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan profil',
            href: edit(),
        },
    ],
};
