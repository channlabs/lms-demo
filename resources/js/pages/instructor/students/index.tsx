import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, Users } from 'lucide-react';
import Heading from '@/components/heading';
import { BulkStudentDialog } from '@/components/lms/bulk-student-dialog';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { OptionSelect } from '@/components/lms/option-select';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { useInitials } from '@/hooks/use-initials';
import { formatRelativeTime } from '@/lib/format';
import { index, show } from '@/routes/instructor/students';
import type { BulkCreatedPayload, Option, Paginated, StudentProgressSummary } from '@/types';

type Props = {
    students: Paginated<StudentProgressSummary>;
    filters: { course: string | null; batch: string | null };
    courses: Option[];
    batches?: Option[];
    scope: 'platform' | 'own';
    bulk_created?: BulkCreatedPayload | null;
};

export default function StudentsIndex({
    students,
    filters,
    courses,
    batches = [],
    scope,
    bulk_created,
}: Props) {
    const getInitials = useInitials();

    setLayoutProps({
        breadcrumbs: [{ title: 'Peserta', href: index() }],
    });

    function filterByCourse(course: string | null): void {
        const query = Object.fromEntries(
            new URL(window.location.href).searchParams,
        );
        delete query.page;

        router.get(
            index.url(),
            { ...query, course: course ?? undefined },
            { preserveState: true, replace: true },
        );
    }

    function filterByBatch(batch: string | null): void {
        const query = Object.fromEntries(
            new URL(window.location.href).searchParams,
        );
        delete query.page;

        router.get(
            index.url(),
            { ...query, batch: batch ?? undefined },
            { preserveState: true, replace: true },
        );
    }

    const columns: ColumnDef<StudentProgressSummary>[] = [
        {
            id: 'student',
            header: 'Peserta',
            cell: ({ row: { original: student } }) => (
                <Link
                    href={show(student.id)}
                    className="group flex items-center gap-3"
                >
                    <Avatar className="size-8">
                        <AvatarImage src={student.avatar ?? undefined} alt="" />
                        <AvatarFallback>
                            {getInitials(student.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div className="grid min-w-0">
                        <div className="flex items-center gap-2">
                            <span className="truncate font-medium group-hover:underline">
                                {student.name}
                            </span>
                            {student.batch && (
                                <Badge variant="outline" className="text-[10px] px-1 py-0">
                                    Batch {String(student.batch).padStart(2, '0')}
                                </Badge>
                            )}
                        </div>
                        <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            {student.participant_id && (
                                <span className="font-mono font-semibold text-primary">
                                    {student.participant_id}
                                </span>
                            )}
                            {student.participant_id && student.email && (
                                <span>·</span>
                            )}
                            <span className="truncate">
                                {student.email}
                            </span>
                        </div>
                    </div>
                    {!student.is_active && (
                        <Badge variant="outline">Tidak Aktif</Badge>
                    )}
                </Link>
            ),
        },
        {
            id: 'courses',
            header: 'Kursus',
            meta: { className: 'hidden sm:table-cell' },
            cell: ({ row: { original: student } }) => (
                <span className="tabular-nums">
                    {student.courses_count}
                    {student.completed_count > 0 && (
                        <span className="text-muted-foreground">
                            {' '}
                            · {student.completed_count} selesai
                        </span>
                    )}
                </span>
            ),
        },
        {
            id: 'progress',
            header: 'Rata-rata progres',
            meta: { className: 'hidden md:table-cell w-48' },
            cell: ({ row: { original: student } }) =>
                student.average_progress === null ? (
                    <span className="text-muted-foreground">Belum terdaftar</span>
                ) : (
                    <div className="flex items-center gap-2">
                        <Progress
                            value={student.average_progress}
                            className="flex-1"
                            aria-label={`Rata-rata progres ${student.name}`}
                        />
                        <span className="w-9 text-right text-xs tabular-nums">
                            {student.average_progress}%
                        </span>
                    </div>
                ),
        },
        {
            id: 'last_activity',
            header: 'Aktivitas terakhir',
            meta: { className: 'hidden lg:table-cell' },
            cell: ({ row: { original: student } }) => (
                <span className="text-muted-foreground">
                    {formatRelativeTime(student.last_activity_at)}
                </span>
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: student } }) => (
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label={`Lihat ${student.name}`}
                    nativeButton={false}
                    render={<Link href={show(student.id)} />}
                >
                    <ChevronRight />
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Peserta" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <Heading
                        title="Peserta"
                        description={
                            scope === 'platform'
                                ? 'Semua peserta di platform beserta progres mereka.'
                                : 'Peserta yang terdaftar di kursus Anda beserta progres mereka.'
                        }
                    />
                    <BulkStudentDialog courses={courses} initialResult={bulk_created} />
                </div>

                <DataTable
                    columns={columns}
                    data={students}
                    getRowId={(student) => String(student.id)}
                    searchable
                    searchPlaceholder="Cari berdasarkan ID peserta, nama, atau email..."
                    toolbar={
                        <div className="flex flex-wrap items-center gap-2">
                            <OptionSelect
                                options={courses}
                                value={filters.course}
                                onValueChange={filterByCourse}
                                placeholder="Semua kursus"
                                emptyLabel="Semua kursus"
                                className="sm:w-56"
                            />
                            {batches.length > 0 && (
                                <OptionSelect
                                    options={batches}
                                    value={filters.batch}
                                    onValueChange={filterByBatch}
                                    placeholder="Semua batch"
                                    emptyLabel="Semua batch"
                                    className="w-36"
                                />
                            )}
                        </div>
                    }
                    emptyState={
                        <EmptyState
                            icon={Users}
                            title="Peserta tidak ditemukan"
                            description={
                                scope === 'platform'
                                    ? 'Coba pencarian atau kursus lain.'
                                    : 'Peserta akan muncul di sini setelah mendaftar di salah satu kursus Anda.'
                            }
                        />
                    }
                />
            </div>
        </>
    );
}
