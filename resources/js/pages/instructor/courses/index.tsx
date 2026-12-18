import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { BookOpen, ImageIcon, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { CourseStatusBadge } from '@/components/lms/course-status-badge';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { OptionSelect } from '@/components/lms/option-select';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { create, edit, index } from '@/routes/instructor/courses';
import { edit as curriculumEdit } from '@/routes/instructor/courses/curriculum';
import type { Course, CourseStatus, Option, Paginated } from '@/types';

type Props = {
    courses: Paginated<Course>;
    filters: { status: CourseStatus | null };
    statuses: Option<CourseStatus>[];
    scope: 'platform' | 'own';
};

export default function CoursesIndex({
    courses,
    filters,
    statuses,
    scope,
}: Props) {
    const title = scope === 'platform' ? 'Semua Kursus' : 'Kursus Saya';

    setLayoutProps({ breadcrumbs: [{ title, href: index() }] });

    function filterByStatus(status: string | null): void {
        const query = Object.fromEntries(
            new URL(window.location.href).searchParams,
        );
        delete query.page;

        router.get(
            index.url(),
            { ...query, status: status ?? undefined },
            { preserveState: true, replace: true },
        );
    }

    const columns: ColumnDef<Course>[] = [
        {
            id: 'title',
            header: 'Kursus',
            cell: ({ row: { original: course } }) => (
                <div className="flex items-center gap-3">
                    <div className="hidden aspect-video w-20 shrink-0 items-center justify-center overflow-hidden border bg-muted sm:flex">
                        {course.thumbnail_url ? (
                            <img
                                src={course.thumbnail_url}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <ImageIcon className="size-4 text-muted-foreground" />
                        )}
                    </div>
                    <div className="grid min-w-0 gap-0.5">
                        <Link
                            href={edit(course)}
                            className="truncate font-medium hover:underline"
                        >
                            {course.title}
                        </Link>
                        <span className="text-xs text-muted-foreground">
                            {course.category?.name ?? 'Tanpa Kategori'} ·{' '}
                            {course.level_label}
                            {scope === 'platform' &&
                                course.instructor &&
                                ` · ${course.instructor.name}`}
                        </span>
                    </div>
                </div>
            ),
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row: { original: course } }) => (
                <CourseStatusBadge
                    status={course.status}
                    label={course.status_label}
                />
            ),
        },
        {
            id: 'curriculum',
            header: 'Kurikulum',
            meta: { className: 'hidden md:table-cell' },
            cell: ({ row: { original: course } }) => (
                <span className="text-muted-foreground">
                    {course.sections_count ?? 0} bagian ·{' '}
                    {course.lessons_count ?? 0} pelajaran
                </span>
            ),
        },
        {
            id: 'updated_at',
            header: 'Diperbarui',
            meta: { className: 'hidden lg:table-cell' },
            cell: ({ row: { original: course } }) => (
                <span className="text-muted-foreground">
                    {formatDateTime(course.updated_at)}
                </span>
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: course } }) => (
                <Button
                    variant="outline"
                    size="sm"
                    nativeButton={false}
                    render={<Link href={curriculumEdit(course)} />}
                >
                    Kurikulum
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title={title} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={title}
                        description={
                            scope === 'platform'
                                ? 'Semua kursus di platform, kurikulum, dan status publikasinya.'
                                : 'Kelola kursus Anda, kurikulum, dan status publikasinya.'
                        }
                    />
                    <Button
                        nativeButton={false}
                        render={<Link href={create()} />}
                    >
                        <Plus />
                        Buat kursus
                    </Button>
                </div>

                <DataTable
                    columns={columns}
                    data={courses}
                    getRowId={(course) => String(course.id)}
                    searchable
                    searchPlaceholder="Cari judul kursus..."
                    toolbar={
                        <OptionSelect
                            options={statuses}
                            value={filters.status}
                            onValueChange={filterByStatus}
                            emptyLabel="Semua status"
                            placeholder="Semua status"
                            className="w-40"
                        />
                    }
                    emptyState={
                        <EmptyState
                            icon={BookOpen}
                            title="Belum ada kursus"
                            description="Buat kursus pertama Anda untuk mulai mengajar."
                        />
                    }
                />
            </div>
        </>
    );
}
