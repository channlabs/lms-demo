import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    BookOpen,
    CircleCheck,
    GraduationCap,
    Mail,
    TrendingUp,
} from 'lucide-react';
import type { ColumnDef } from '@/components/lms/data-table';
import { DataTable } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { StatCard } from '@/components/lms/stat-card';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { useInitials } from '@/hooks/use-initials';
import { formatDate, formatRelativeTime } from '@/lib/format';
import { show as gradebookShow } from '@/routes/instructor/courses/gradebook';
import { index, show } from '@/routes/instructor/students';
import type { EnrollmentStatus, StudentCourseProgress } from '@/types';

type Props = {
    student: {
        id: number;
        participant_id?: string | null;
        batch?: number | null;
        name: string;
        email: string;
        avatar: string | null;
        is_active: boolean;
        joined_at: string | null;
    };
    stats: {
        courses: number;
        completed: number;
        average_progress: number | null;
        lessons_completed: number;
    };
    enrollments: StudentCourseProgress[];
};

const statusVariants: Record<
    EnrollmentStatus,
    'default' | 'secondary' | 'outline'
> = {
    active: 'secondary',
    completed: 'default',
    dropped: 'outline',
};

export default function StudentsShow({ student, stats, enrollments }: Props) {
    const getInitials = useInitials();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Peserta', href: index() },
            { title: student.name, href: show(student.id) },
        ],
    });

    const columns: ColumnDef<StudentCourseProgress>[] = [
        {
            id: 'course',
            header: 'Kursus',
            cell: ({ row: { original: enrollment } }) => (
                <div className="grid min-w-0">
                    <span className="truncate font-medium">
                        {enrollment.course.title}
                    </span>
                    <span className="truncate text-xs text-muted-foreground">
                        {enrollment.last_lesson_title
                            ? `Terakhir: ${enrollment.last_lesson_title}`
                            : `${enrollment.course.lessons_count} pelajaran`}
                    </span>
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
            meta: { className: 'hidden md:table-cell w-48' },
            cell: ({ row: { original: enrollment } }) => (
                <div className="flex items-center gap-2">
                    <Progress
                        value={enrollment.progress_percent}
                        className="flex-1"
                        aria-label={`Progres ${enrollment.course.title}`}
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
                </span>
            ),
        },
        {
            id: 'last_activity',
            header: 'Aktivitas terakhir',
            meta: { className: 'hidden lg:table-cell' },
            cell: ({ row: { original: enrollment } }) => (
                <span className="text-muted-foreground">
                    {enrollment.completed_at
                        ? `Selesai ${formatDate(enrollment.completed_at)}`
                        : formatRelativeTime(enrollment.last_activity_at)}
                </span>
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { className: 'text-right' },
            cell: ({ row: { original: enrollment } }) => (
                <Button
                    variant="outline"
                    size="sm"
                    nativeButton={false}
                    render={<Link href={gradebookShow(enrollment.course.id)} />}
                >
                    Nilai
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title={student.name} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-center gap-4">
                    <Avatar className="size-14">
                        <AvatarImage src={student.avatar ?? undefined} alt="" />
                        <AvatarFallback className="text-lg">
                            {getInitials(student.name)}
                        </AvatarFallback>
                    </Avatar>
                    <div className="grid min-w-0 gap-1">
                        <h1 className="flex flex-wrap items-center gap-2 text-xl font-medium tracking-tight">
                            {student.name}
                            {student.participant_id && (
                                <Badge variant="secondary" className="font-mono text-xs">
                                    ID: {student.participant_id}
                                </Badge>
                            )}
                            {student.batch && (
                                <Badge variant="outline" className="text-xs">
                                    Batch {String(student.batch).padStart(2, '0')}
                                </Badge>
                            )}
                            {!student.is_active && (
                                <Badge variant="outline">Tidak Aktif</Badge>
                            )}
                        </h1>
                        <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                            <span className="inline-flex items-center gap-1.5">
                                <Mail className="size-3.5" />
                                {student.email}
                            </span>
                            {student.joined_at && (
                                <span>
                                    Bergabung {formatDate(student.joined_at)}
                                </span>
                            )}
                        </p>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        title="Kursus"
                        icon={BookOpen}
                        value={stats.courses}
                        description="Pendaftaran aktif atau selesai"
                    />
                    <StatCard
                        title="Kursus selesai"
                        icon={GraduationCap}
                        value={stats.completed}
                    />
                    <StatCard
                        title="Rata-rata progres"
                        icon={TrendingUp}
                        value={
                            stats.average_progress === null
                                ? '-'
                                : `${stats.average_progress}%`
                        }
                    />
                    <StatCard
                        title="Pelajaran selesai"
                        icon={CircleCheck}
                        value={stats.lessons_completed}
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Progres kursus</CardTitle>
                        <CardDescription>
                            Semua pendaftaran peserta ini yang dapat Anda kelola
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <DataTable
                            columns={columns}
                            data={enrollments}
                            getRowId={(enrollment) => String(enrollment.id)}
                            emptyState={
                                <EmptyState
                                    icon={BookOpen}
                                    title="Belum mendaftar kursus"
                                    description="Peserta ini belum mendaftar di kursus mana pun."
                                />
                            }
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
