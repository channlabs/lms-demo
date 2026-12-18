import { Form } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarClock,
    Download,
    FileText,
    MessageSquare,
    Upload,
} from 'lucide-react';
import { store as submitWork } from '@/actions/App/Http/Controllers/Student/SubmissionController';
import { RichTextContent } from '@/components/lms/rich-text-content';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import type { AssignmentSummary, SubmissionStatus } from '@/types';

const statusVariants: Record<
    SubmissionStatus,
    'default' | 'secondary' | 'outline'
> = {
    submitted: 'secondary',
    graded: 'default',
    returned: 'outline',
};

export function AssignmentPanel({
    assignment,
}: {
    assignment: AssignmentSummary;
}) {
    const submission = assignment.submission;

    return (
        <section className="grid gap-6 border p-4 md:p-6">
            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <span className="flex items-center gap-1">
                    <CalendarClock className="size-4" />
                    Batas waktu:{' '}
                    <span className="font-medium">
                        {assignment.due_at_iso
                            ? formatDateTime(assignment.due_at_iso)
                            : 'Tidak ada'}
                    </span>
                </span>
                <span>Nilai maks. {assignment.max_score}</span>
                <span>Tipe: {assignment.submission_type_label}</span>
                {assignment.is_past_due && (
                    <Badge variant="destructive">Melewati batas waktu</Badge>
                )}
            </div>

            {assignment.instructions && (
                <RichTextContent html={assignment.instructions} />
            )}

            {submission && (
                <div className="grid gap-3 border bg-muted/30 p-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="text-sm font-semibold">
                            Pengumpulan Anda
                        </h2>
                        <Badge variant={statusVariants[submission.status]}>
                            {submission.status_label}
                        </Badge>
                        {submission.is_late && (
                            <Badge variant="destructive">Terlambat</Badge>
                        )}
                        <span className="text-xs text-muted-foreground">
                            {formatDateTime(submission.submitted_at)}
                        </span>
                    </div>

                    {submission.file_url && (
                        <Button
                            variant="outline"
                            size="sm"
                            className="w-fit"
                            nativeButton={false}
                            render={<a href={submission.file_url} />}
                        >
                            <Download />
                            {submission.file_name}
                        </Button>
                    )}
                    {submission.text_content && (
                        <p className="text-sm whitespace-pre-line">
                            {submission.text_content}
                        </p>
                    )}

                    {submission.status === 'graded' &&
                        submission.score !== null && (
                            <div className="grid gap-1">
                                <p className="text-sm">
                                    Nilai:{' '}
                                    <span className="text-lg font-semibold tabular-nums">
                                        {submission.score}
                                    </span>{' '}
                                    / {assignment.max_score}
                                </p>
                                <Progress
                                    value={
                                        (submission.score /
                                            assignment.max_score) *
                                        100
                                    }
                                />
                            </div>
                        )}

                    {submission.feedback && (
                        <Alert>
                            <MessageSquare />
                            <AlertTitle>
                                {submission.status === 'returned'
                                    ? 'Catatan revisi dari instruktur'
                                    : 'Umpan balik instruktur'}
                            </AlertTitle>
                            <AlertDescription className="whitespace-pre-line">
                                {submission.feedback}
                            </AlertDescription>
                        </Alert>
                    )}
                </div>
            )}

            {assignment.can_submit ? (
                <SubmissionForm assignment={assignment} />
            ) : (
                assignment.submit_blocked_reason &&
                submission?.status !== 'graded' && (
                    <Alert>
                        <AlertCircle />
                        <AlertDescription>
                            {assignment.submit_blocked_reason}
                        </AlertDescription>
                    </Alert>
                )
            )}
        </section>
    );
}

function SubmissionForm({ assignment }: { assignment: AssignmentSummary }) {
    const acceptsFile = assignment.submission_type !== 'text';
    const acceptsText = assignment.submission_type !== 'file';
    const isResubmission = assignment.submission !== null;

    return (
        <Form
            {...submitWork.form(assignment.id)}
            options={{ preserveScroll: true }}
            resetOnSuccess={['file']}
        >
            {({ errors, processing, progress }) => (
                <FieldSet>
                    <FieldLegend>
                        {isResubmission ? 'Kumpulkan Ulang' : 'Kumpulkan tugas'}
                    </FieldLegend>
                    {assignment.is_past_due && (
                        <FieldDescription className="text-destructive">
                            Batas waktu telah terlewat. Pengumpulan Anda akan
                            ditandai terlambat.
                        </FieldDescription>
                    )}

                    <FieldGroup>
                        {acceptsText && (
                            <Field
                                data-invalid={
                                    Boolean(errors.text_content) || undefined
                                }
                            >
                                <FieldLabel htmlFor="text_content">
                                    Jawaban
                                </FieldLabel>
                                <Textarea
                                    id="text_content"
                                    name="text_content"
                                    rows={6}
                                    placeholder="Tulis jawaban Anda..."
                                    defaultValue={
                                        assignment.submission?.text_content ??
                                        ''
                                    }
                                    aria-invalid={
                                        Boolean(errors.text_content) ||
                                        undefined
                                    }
                                />
                                <FieldError>{errors.text_content}</FieldError>
                            </Field>
                        )}

                        {acceptsFile && (
                            <Field
                                data-invalid={Boolean(errors.file) || undefined}
                            >
                                <FieldLabel htmlFor="submission-file">
                                    <FileText className="size-4" />
                                    Berkas
                                </FieldLabel>
                                <Input
                                    id="submission-file"
                                    name="file"
                                    type="file"
                                    accept={assignment.accepted_extensions
                                        .map((extension) => `.${extension}`)
                                        .join(',')}
                                    aria-invalid={
                                        Boolean(errors.file) || undefined
                                    }
                                />
                                <FieldDescription>
                                    {assignment.accepted_extensions.join(', ')}{' '}
                                    · maks.{' '}
                                    {Math.round(
                                        assignment.max_file_size_kb / 1024,
                                    )}{' '}
                                    MB
                                    {isResubmission &&
                                        assignment.submission?.file_name &&
                                        ' · biarkan kosong untuk tetap menggunakan berkas sebelumnya'}
                                </FieldDescription>
                                {progress && (
                                    <Progress
                                        value={progress.percentage ?? 0}
                                    />
                                )}
                                <FieldError>{errors.file}</FieldError>
                            </Field>
                        )}

                        <Field orientation="horizontal">
                            <Button type="submit" disabled={processing}>
                                <Upload />
                                {isResubmission ? 'Kumpulkan Ulang' : 'Kumpulkan'}
                            </Button>
                        </Field>
                    </FieldGroup>
                </FieldSet>
            )}
        </Form>
    );
}
