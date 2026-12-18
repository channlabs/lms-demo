import { Head, router, setLayoutProps } from '@inertiajs/react';
import { UserMinus, UserPlus, Users } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/Instructor/EnrollmentController';
import { BulkStudentDialog } from '@/components/lms/bulk-student-dialog';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { CourseManageHeader } from '@/components/lms/course-manage-header';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { OptionSelect } from '@/components/lms/option-select';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Progress } from '@/components/ui/progress';
import { useInitials } from '@/hooks/use-initials';
import { formatDate } from '@/lib/format';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit } from '@/routes/instructor/courses';
import { index as studentsIndex } from '@/routes/instructor/courses/students';
import type {
    Course,
    Enrollment,
    EnrollmentStatus,
    Option,
    Paginated,
} from '@/types';

type Candidate = {
    id: number;
    participant_id?: string | null;
    name: string;
    email: string;
};

type Props = {
    course: Course;
    enrollments: Paginated<Enrollment>;
    filters: { status: EnrollmentStatus | null };
    statuses: Option<EnrollmentStatus>[];
    candidates?: Candidate[];
};

const statusVariants: Record<
    EnrollmentStatus,
    'default' | 'secondary' | 'outline'
> = {
    active: 'secondary',
    completed: 'default',
    dropped: 'outline',
};

export default function CourseStudents({
    course,
    enrollments,
    filters,
    statuses,
    candidates,
}: Props) {
    const getInitials = useInitials();

    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: edit(course) },
            { title: 'Peserta', href: studentsIndex(course) },
        ],
    });

    function filterByStatus(status: string | null): void {
        const query = Object.fromEntries(
            new URL(window.location.href).searchParams,
        );
        delete query.page;

        router.get(
            studentsIndex.url(course),
            { ...query, status: status ?? undefined },
            { preserveState: true, replace: true },
        );
    }

    const columns: ColumnDef<Enrollment>[] = [
        {
            id: 'student',
            header: 'Peserta',
            cell: ({ row: { original: enrollment } }) =>
                enrollment.user && (
                    <div className="flex items-center gap-3">
                        <Avatar className="size-8">
                            <AvatarImage
                                src={enrollment.user.avatar ?? undefined}
                                alt=""
                            />
                            <AvatarFallback>
                                {getInitials(enrollment.user.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="grid min-w-0">
                            <span className="truncate font-medium">
                                {enrollment.user.name}
                            </span>
                            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                {enrollment.user.participant_id && (
                                    <span className="font-mono font-semibold text-primary">
                                        {enrollment.user.participant_id}
                                    </span>
                                )}
                                {enrollment.user.participant_id && enrollment.user.email && (
                                    <span>·</span>
                                )}
                                <span className="truncate">
                                    {enrollment.user.email}
                                </span>
                            </div>
                        </div>
                    </div>
                ),
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row: { original: enrollment } }) => (
                <Badge variant={statusVariants[enrollment.status]}>
                    {enrollment.status_label}
                </Badge>
            ),
        },
        {
            id: 'progress',
            header: 'Progres',
            meta: { className: 'hidden md:table-cell w-40' },
            cell: ({ row: { original: enrollment } }) => (
                <div className="flex items-center gap-2">
                    <Progress
                        value={enrollment.progress_percent}
                        className="flex-1"
                    />
                    <span className="w-9 text-right text-xs tabular-nums">
                        {enrollment.progress_percent}%
                    </span>
                </div>
            ),
        },
        {
            id: 'enrolled_at',
            header: 'Terdaftar',
            meta: { className: 'hidden lg:table-cell' },
            cell: ({ row: { original: enrollment } }) => (
                <span className="text-muted-foreground">
                    {formatDate(enrollment.enrolled_at)}
                    {enrollment.is_manual && ' · manual'}
                </span>
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: enrollment } }) =>
                enrollment.status !== 'dropped' && (
                    <ConfirmDialog
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label={`Hapus ${enrollment.user?.name}`}
                            />
                        }
                        triggerLabel={<UserMinus />}
                        title="Hapus peserta?"
                        description={`${enrollment.user?.name} tidak akan dapat mengakses kursus ini lagi. Progres mereka tetap tersimpan jika didaftarkan kembali.`}
                        confirmLabel="Hapus"
                        onConfirm={(finish) =>
                            router.visit(destroy(enrollment), {
                                preserveScroll: true,
                                onFinish: finish,
                            })
                        }
                    />
                ),
        },
    ];

    return (
        <>
            <Head title={`Peserta - ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <CourseManageHeader course={course} />

                <DataTable
                    columns={columns}
                    data={enrollments}
                    getRowId={(enrollment) => String(enrollment.id)}
                    searchable
                    searchPlaceholder="Cari ID peserta, nama, atau email..."
                    toolbar={
                        <>
                            <OptionSelect
                                options={statuses}
                                value={filters.status}
                                onValueChange={filterByStatus}
                                emptyLabel="Semua status"
                                placeholder="Semua status"
                                className="w-36"
                            />
                            <AddStudentDialog
                                course={course}
                                candidates={candidates}
                            />
                            <BulkStudentDialog
                                courses={[{ value: String(course.id), label: course.title }]}
                            />
                        </>
                    }
                    emptyState={
                        <EmptyState
                            icon={Users}
                            title="Belum ada peserta"
                            description="Bagikan kode pendaftaran atau tambahkan peserta secara manual."
                        />
                    }
                />
            </div>
        </>
    );
}

function AddStudentDialog({
    course,
    candidates,
}: {
    course: Course;
    candidates?: Candidate[];
}) {
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(false);
    const [submittingId, setSubmittingId] = useState<number | null>(null);
    const isFirstSearch = useRef(true);

    function loadCandidates(candidateSearch: string): void {
        router.reload({
            only: ['candidates'],
            data: { candidate_search: candidateSearch || undefined },
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    }

    useEffect(() => {
        if (!open) {
            return;
        }

        if (isFirstSearch.current) {
            isFirstSearch.current = false;
            loadCandidates(search);

            return;
        }

        const timeout = setTimeout(() => loadCandidates(search), 300);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, open]);

    function addStudent(candidate: Candidate): void {
        router.visit(store(course), {
            data: { user_id: candidate.id },
            preserveScroll: true,
            onStart: () => setSubmittingId(candidate.id),
            onFinish: () => setSubmittingId(null),
            onSuccess: () => loadCandidates(search),
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                isFirstSearch.current = true;
            }}
        >
            <DialogTrigger render={<Button />}>
                <UserPlus />
                Tambah peserta
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Tambah peserta</DialogTitle>
                    <DialogDescription>
                        Cari peserta berdasarkan ID peserta, nama, atau email.
                        Peserta yang ditambahkan manual tidak dibatasi oleh kuota.
                    </DialogDescription>
                </DialogHeader>
                <Command shouldFilter={false} className="border">
                    <CommandInput
                        value={search}
                        onValueChange={setSearch}
                        placeholder="Cari ID peserta, nama, atau email..."
                    />
                    <CommandList>
                        <CommandEmpty>
                            {loading || candidates === undefined
                                ? 'Memuat...'
                                : 'Peserta tidak ditemukan.'}
                        </CommandEmpty>
                        {(candidates ?? []).map((candidate) => (
                            <CommandItem
                                key={candidate.id}
                                value={String(candidate.id)}
                                disabled={submittingId !== null}
                                onSelect={() => addStudent(candidate)}
                            >
                                <div className="grid min-w-0 flex-1">
                                    <span className="truncate">
                                        {candidate.name}
                                    </span>
                                    <span className="truncate text-xs text-muted-foreground">
                                        {candidate.participant_id
                                            ? `${candidate.participant_id} · `
                                            : ''}
                                        {candidate.email}
                                    </span>
                                </div>
                                <UserPlus className="text-muted-foreground" />
                            </CommandItem>
                        ))}
                    </CommandList>
                </Command>
            </DialogContent>
        </Dialog>
    );
}
