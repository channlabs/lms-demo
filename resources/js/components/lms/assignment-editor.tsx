import { Form, Link } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import { useState } from 'react';
import { update } from '@/actions/App/Http/Controllers/Instructor/AssignmentController';
import { DateTimePicker } from '@/components/lms/date-time-picker';
import { OptionSelect } from '@/components/lms/option-select';
import { RichTextEditor } from '@/components/lms/rich-text-editor';
import { SwitchField } from '@/components/lms/switch-field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { index as submissionsIndex } from '@/routes/instructor/submissions';
import type { Assignment, Option, SubmissionType } from '@/types';

type AssignmentEditorProps = {
    assignment: Assignment;
    submissionTypes: Option<SubmissionType>[];
};

export function AssignmentEditor({
    assignment,
    submissionTypes,
}: AssignmentEditorProps) {
    const [submissionType, setSubmissionType] = useState<string | null>(
        assignment.submission_type,
    );

    return (
        <Card>
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-2">
                <div className="grid gap-1">
                    <CardTitle>Pengaturan tugas</CardTitle>
                    <CardDescription>
                        {assignment.submissions_count ?? 0} pengumpulan ·{' '}
                        {assignment.ungraded_count ?? 0} menunggu penilaian
                    </CardDescription>
                </div>
                <Button
                    variant="outline"
                    nativeButton={false}
                    render={<Link href={submissionsIndex(assignment.id)} />}
                >
                    <ClipboardCheck />
                    Lihat pengumpulan
                </Button>
            </CardHeader>
            <CardContent>
                <Form
                    {...update.form(assignment.id)}
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => {
                        const extensionError =
                            errors.allowed_extensions ??
                            Object.entries(errors).find(([key]) =>
                                key.startsWith('allowed_extensions.'),
                            )?.[1];

                        return (
                            <FieldGroup>
                                <Field
                                    data-invalid={
                                        Boolean(errors.instructions) ||
                                        undefined
                                    }
                                >
                                    <FieldLabel htmlFor="assignment-instructions">
                                        Petunjuk tugas
                                    </FieldLabel>
                                    <RichTextEditor
                                        id="assignment-instructions"
                                        name="instructions"
                                        defaultValue={assignment.instructions}
                                        placeholder="Jelaskan apa yang harus dikerjakan dan dikumpulkan oleh peserta..."
                                        invalid={Boolean(errors.instructions)}
                                    />
                                    <FieldError>
                                        {errors.instructions}
                                    </FieldError>
                                </Field>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field
                                        data-invalid={
                                            Boolean(errors.due_at) || undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="due_at">
                                            Batas waktu
                                        </FieldLabel>
                                        <DateTimePicker
                                            id="due_at"
                                            name="due_at"
                                            defaultValue={assignment.due_at}
                                            placeholder="Tanpa batas waktu"
                                        />
                                        <FieldError>{errors.due_at}</FieldError>
                                    </Field>
                                    <Field
                                        data-invalid={
                                            Boolean(errors.max_score) ||
                                            undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="max_score">
                                            Nilai maksimal
                                        </FieldLabel>
                                        <Input
                                            id="max_score"
                                            name="max_score"
                                            placeholder="cth. 100"
                                            type="number"
                                            min={1}
                                            max={1000}
                                            required
                                            defaultValue={assignment.max_score}
                                            aria-invalid={
                                                Boolean(errors.max_score) ||
                                                undefined
                                            }
                                        />
                                        <FieldError>
                                            {errors.max_score}
                                        </FieldError>
                                    </Field>
                                    <Field
                                        data-invalid={
                                            Boolean(errors.submission_type) ||
                                            undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="submission_type">
                                            Tipe pengumpulan
                                        </FieldLabel>
                                        <OptionSelect
                                            id="submission_type"
                                            name="submission_type"
                                            options={submissionTypes}
                                            value={submissionType}
                                            onValueChange={setSubmissionType}
                                            placeholder="Pilih tipe pengumpulan"
                                        />
                                        <FieldError>
                                            {errors.submission_type}
                                        </FieldError>
                                    </Field>
                                </div>

                                {submissionType !== 'text' && (
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <Field
                                            className="sm:col-span-2"
                                            data-invalid={
                                                Boolean(extensionError) ||
                                                undefined
                                            }
                                        >
                                            <FieldLabel htmlFor="allowed_extensions">
                                                Ekstensi berkas yang diizinkan
                                            </FieldLabel>
                                            <Input
                                                id="allowed_extensions"
                                                name="allowed_extensions"
                                                defaultValue={(
                                                    assignment.allowed_extensions ??
                                                    []
                                                ).join(', ')}
                                                placeholder={`Default: ${assignment.accepted_extensions.join(', ')}`}
                                                aria-invalid={
                                                    Boolean(extensionError) ||
                                                    undefined
                                                }
                                            />
                                            <FieldDescription>
                                                Pisahkan dengan koma, cth. pdf,
                                                docx, zip.
                                            </FieldDescription>
                                            <FieldError>
                                                {extensionError}
                                            </FieldError>
                                        </Field>
                                        <Field
                                            data-invalid={
                                                Boolean(
                                                    errors.max_file_size_mb,
                                                ) || undefined
                                            }
                                        >
                                            <FieldLabel htmlFor="max_file_size_mb">
                                                Ukuran maks. (MB)
                                            </FieldLabel>
                                            <Input
                                                id="max_file_size_mb"
                                                name="max_file_size_mb"
                                                placeholder="cth. 10"
                                                type="number"
                                                min={1}
                                                max={50}
                                                required
                                                defaultValue={Math.round(
                                                    assignment.max_file_size_kb /
                                                        1024,
                                                )}
                                                aria-invalid={
                                                    Boolean(
                                                        errors.max_file_size_mb,
                                                    ) || undefined
                                                }
                                            />
                                            <FieldError>
                                                {errors.max_file_size_mb}
                                            </FieldError>
                                        </Field>
                                    </div>
                                )}
                                {submissionType === 'text' && (
                                    <input
                                        type="hidden"
                                        name="max_file_size_mb"
                                        value={Math.round(
                                            assignment.max_file_size_kb / 1024,
                                        )}
                                    />
                                )}

                                <SwitchField
                                    id="allow_late"
                                    name="allow_late"
                                    label="Terima pengumpulan terlambat"
                                    description="Pengumpulan setelah batas waktu tetap diterima dan ditandai terlambat."
                                    defaultChecked={assignment.allow_late}
                                />

                                <Field orientation="horizontal">
                                    <Button type="submit" disabled={processing}>
                                        Simpan pengaturan
                                    </Button>
                                </Field>
                            </FieldGroup>
                        );
                    }}
                </Form>
            </CardContent>
        </Card>
    );
}
