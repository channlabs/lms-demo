import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardCheck, Download, Inbox } from 'lucide-react';
import { useState } from 'react';
import { grade } from '@/actions/App/Http/Controllers/Instructor/SubmissionController';
import Heading from '@/components/heading';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { StatCard } from '@/components/lms/stat-card';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useInitials } from '@/hooks/use-initials';
import { formatDateTime } from '@/lib/format';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit as courseEdit } from '@/routes/instructor/courses';
import { edit as lessonEdit } from '@/routes/instructor/lessons';
import { index as submissionsIndex } from '@/routes/instructor/submissions';
import type {
    Assignment,
    Paginated,
    Submission,
    SubmissionStatus,
} from '@/types';

type Props = {
    assignment: Assignment;
    lesson: { id: number; title: string };
    course: { id: number; title: string };
    submissions: Paginated<Submission>;
    filters: { status: string | null };
    stats: { students: number; submitted: number; ungraded: number };
};

const statusVariants: Record<
    SubmissionStatus,
    'default' | 'secondary' | 'outline'
> = {
    submitted: 'secondary',
    graded: 'default',
    returned: 'outline',
};

const filterTabs = [
    { value: 'all', label: 'Semua' },
    { value: 'submitted', label: 'Belum Dinilai' },
    { value: 'graded', label: 'Sudah Dinilai' },
    { value: 'returned', label: 'Dikembalikan' },
    { value: 'late', label: 'Terlambat' },
];

export default function AssignmentSubmissions({
    assignment,
    lesson,
    course,
    submissions,
    filters,
    stats,
}: Props) {
    const getInitials = useInitials();
    const [grading, setGrading] = useState<Submission | null>(null);

    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: courseEdit(course.id) },
            { title: lesson.title, href: lessonEdit(lesson.id) },
            { title: 'Pengumpulan Tugas', href: submissionsIndex(assignment.id) },
        ],
    });

    function filterBy(status: string): void {
        router.get(
            submissionsIndex.url(assignment.id),
            { status: status === 'all' ? undefined : status },
            { preserveState: true, replace: true },
        );
    }

    const columns: ColumnDef<Submission>[] = [
        {
            id: 'student',
            header: 'Peserta',
            cell: ({ row: { original: submission } }) =>
                submission.user && (
                    <div className="flex items-center gap-3">
                        <Avatar className="size-8">
                            <AvatarImage
                                src={submission.user.avatar ?? undefined}
                                alt=""
                            />
                            <AvatarFallback>
                                {getInitials(submission.user.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="grid min-w-0">
                            <span className="truncate font-medium">
                                {submission.user.name}
                            </span>
                            <span className="truncate text-xs text-muted-foreground">
                                {submission.user.email}
                            </span>
                        </div>
                    </div>
                ),
        },
        {
            accessorKey: 'submitted_at',
            header: 'Dikumpulkan',
            meta: { className: 'hidden md:table-cell' },
            cell: ({ row: { original: submission } }) => (
                <div className="flex flex-wrap items-center gap-1 text-muted-foreground">
                    {formatDateTime(submission.submitted_at)}
                    {submission.is_late && (
                        <Badge variant="destructive">Terlambat</Badge>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row: { original: submission } }) => (
                <Badge variant={statusVariants[submission.status]}>
                    {submission.status_label}
                </Badge>
            ),
        },
        {
            accessorKey: 'score',
            header: 'Nilai',
            meta: { className: 'tabular-nums' },
            cell: ({ row: { original: submission } }) =>
                submission.status === 'graded' && submission.score !== null
                    ? `${submission.score}/${assignment.max_score}`
                    : '—',
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: submission } }) => (
                <Button
                    size="sm"
                    variant={
                        submission.status === 'submitted'
                            ? 'default'
                            : 'outline'
                    }
                    onClick={() => setGrading(submission)}
                >
                    {submission.status === 'submitted' ? 'Beri Nilai' : 'Lihat'}
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title={`Pengumpulan - ${lesson.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={lesson.title}
                        description={`${course.title} · ${assignment.due_at_iso ? `Batas waktu ${formatDateTime(assignment.due_at_iso)}` : 'Tanpa batas waktu'}`}
                    />
                    <Button
                        variant="outline"
                        nativeButton={false}
                        render={<Link href={lessonEdit(lesson.id)} />}
                    >
                        <ArrowLeft />
                        Pengaturan tugas
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        title="Peserta terdaftar"
                        value={stats.students}
                    />
                    <StatCard
                        title="Dikumpulkan"
                        value={stats.submitted}
                        icon={Inbox}
                    />
                    <StatCard
                        title="Menunggu penilaian"
                        value={stats.ungraded}
                        icon={ClipboardCheck}
                    />
                </div>

                <Tabs
                    value={filters.status ?? 'all'}
                    onValueChange={(value) => filterBy(String(value))}
                >
                    <TabsList>
                        {filterTabs.map((tab) => (
                            <TabsTrigger key={tab.value} value={tab.value}>
                                {tab.label}
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </Tabs>

                <DataTable
                    columns={columns}
                    data={submissions}
                    getRowId={(submission) => String(submission.id)}
                    searchable
                    searchPlaceholder="Cari nama atau email..."
                    emptyState={
                        <EmptyState
                            icon={Inbox}
                            title="Belum ada pengumpulan"
                            description="Pengumpulan tugas peserta akan muncul di sini."
                        />
                    }
                />
            </div>

            {grading && (
                <GradeSubmissionDialog
                    key={grading.id}
                    submission={grading}
                    maxScore={assignment.max_score}
                    onClose={() => setGrading(null)}
                />
            )}
        </>
    );
}

function GradeSubmissionDialog({
    submission,
    maxScore,
    onClose,
}: {
    submission: Submission;
    maxScore: number;
    onClose: () => void;
}) {
    const form = useForm<{
        action: 'grade' | 'return';
        score: string;
        feedback: string;
    }>({
        action: 'grade',
        score: submission.score === null ? '' : String(submission.score),
        feedback: submission.feedback ?? '',
    });

    function send(action: 'grade' | 'return'): void {
        form.transform((data) => ({ ...data, action }));
        form.submit(grade(submission.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{submission.user?.name}</DialogTitle>
                    <DialogDescription>
                        Dikumpulkan {formatDateTime(submission.submitted_at)}
                        {submission.is_late && ' (terlambat)'}
                    </DialogDescription>
                </DialogHeader>

                <FieldGroup>
                    {submission.file_url && (
                        <Button
                            variant="outline"
                            className="w-fit"
                            nativeButton={false}
                            render={<a href={submission.file_url} />}
                        >
                            <Download />
                            {submission.file_name}
                        </Button>
                    )}
                    {submission.text_content && (
                        <div className="max-h-64 overflow-y-auto border bg-muted/30 p-3 text-sm whitespace-pre-line">
                            {submission.text_content}
                        </div>
                    )}

                    <Field
                        data-invalid={Boolean(form.errors.score) || undefined}
                    >
                        <FieldLabel htmlFor="grade-score">
                            Nilai (maks. {maxScore})
                        </FieldLabel>
                        <Input
                            id="grade-score"
                            type="number"
                            min={0}
                            max={maxScore}
                            step="0.01"
                            value={form.data.score}
                            placeholder={`0–${maxScore}`}
                            onChange={(event) =>
                                form.setData('score', event.target.value)
                            }
                            className="w-32"
                            aria-invalid={
                                Boolean(form.errors.score) || undefined
                            }
                        />
                        <FieldError>{form.errors.score}</FieldError>
                    </Field>

                    <Field
                        data-invalid={
                            Boolean(form.errors.feedback) || undefined
                        }
                    >
                        <FieldLabel htmlFor="grade-feedback">
                            Umpan balik
                        </FieldLabel>
                        <Textarea
                            id="grade-feedback"
                            rows={4}
                            value={form.data.feedback}
                            placeholder="Tulis umpan balik untuk peserta..."
                            onChange={(event) =>
                                form.setData('feedback', event.target.value)
                            }
                            aria-invalid={
                                Boolean(form.errors.feedback) || undefined
                            }
                        />
                        <FieldError>{form.errors.feedback}</FieldError>
                    </Field>
                </FieldGroup>

                <DialogFooter>
                    <DialogClose render={<Button variant="ghost" />}>
                        Batal
                    </DialogClose>
                    <Button
                        variant="outline"
                        disabled={form.processing}
                        onClick={() => send('return')}
                    >
                        Kembalikan untuk revisi
                    </Button>
                    <Button
                        disabled={form.processing}
                        onClick={() => send('grade')}
                    >
                        Simpan nilai
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
