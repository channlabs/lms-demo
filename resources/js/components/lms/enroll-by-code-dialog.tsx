import { Form } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import type { ReactElement } from 'react';
import { storeByCode } from '@/actions/App/Http/Controllers/EnrollmentController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export function EnrollByCodeDialog({
    trigger = <Button variant="outline" />,
}: {
    trigger?: ReactElement;
}) {
    return (
        <Dialog>
            <DialogTrigger render={trigger}>
                <KeyRound />
                Gabung dengan kode
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Gabung dengan kode</DialogTitle>
                    <DialogDescription>
                        Masukkan 8 karakter kode pendaftaran yang diberikan oleh
                        instruktur Anda.
                    </DialogDescription>
                </DialogHeader>
                <Form {...storeByCode.form()} className="grid gap-6">
                    {({ errors, processing }) => {
                        const error = errors.code ?? errors.enrollment;

                        return (
                            <>
                                <FieldGroup>
                                    <Field
                                        data-invalid={
                                            Boolean(error) || undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="enroll-code">
                                            Kode pendaftaran
                                        </FieldLabel>
                                        <Input
                                            id="enroll-code"
                                            name="code"
                                            required
                                            autoFocus
                                            autoComplete="off"
                                            maxLength={8}
                                            placeholder="cth. ABCD2345"
                                            className="font-mono uppercase"
                                            aria-invalid={
                                                Boolean(error) || undefined
                                            }
                                        />
                                        <FieldError>{error}</FieldError>
                                    </Field>
                                </FieldGroup>
                                <DialogFooter>
                                    <DialogClose
                                        render={<Button variant="outline" />}
                                    >
                                        Batal
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        Gabung
                                    </Button>
                                </DialogFooter>
                            </>
                        );
                    }}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
