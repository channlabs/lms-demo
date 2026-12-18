import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    ClipboardCheck,
    Star,
    TrendingDown,
    TrendingUp,
    UserPlus,
    Users,
} from 'lucide-react';
import { EnrollmentTrendChart } from '@/components/dashboard/enrollment-trend-chart';
import { EmptyState } from '@/components/lms/empty-state';
import { StatCard } from '@/components/lms/stat-card';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useInitials } from '@/hooks/use-initials';
import { formatRelativeTime } from '@/lib/format';
import { index as gradingIndex } from '@/routes/instructor/grading';
import { index as submissionsIndex } from '@/routes/instructor/submissions';
import type { TeachingDashboard, TeachingStats, TopCourse } from '@/types';

export function TeachingOverview({ data }: { data: TeachingDashboard }) {
    const { stats } = data;

    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    title="Peserta"
                    icon={Users}
                    value={stats.students.toLocaleString('en-US')}
                    description={
                        stats.completion_rate === null
                            ? 'Belum ada pendaftaran'
                            : `${stats.completion_rate}% tingkat penyelesaian`
                    }
                />
                <StatCard
                    title="Pendaftaran baru"
                    icon={UserPlus}
                    value={stats.new_enrollments.toLocaleString('en-US')}
                    description={<EnrollmentChange stats={stats} />}
                />
                <StatCard
                    title="Kursus dipublikasikan"
                    icon={BookOpen}
                    value={stats.published_courses}
                    description={`${stats.courses - stats.published_courses} belum dipublikasikan · ${stats.courses} total`}
                />
                <StatCard
                    title="Rata-rata penilaian"
                    icon={Star}
                    value={
                        stats.average_rating === null
                            ? '-'
                            : stats.average_rating.toFixed(1)
                    }
                    description={
                        stats.reviews_count === 0
                            ? 'Belum ada ulasan'
                            : `Dari ${stats.reviews_count} ulasan`
                    }
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-7">
                <div className="lg:col-span-4">
                    <EnrollmentTrendChart trend={data.enrollment_trend} />
                </div>
                <div className="lg:col-span-3">
                    <TopCourses courses={data.top_courses} />
                </div>
            </div>

            <PendingSubmissions
                submissions={data.pending_submissions}
                total={stats.pending_grading}
            />
        </div>
    );
}

/**
 * Compares the last 30 days with the 30 days before.
 */
function EnrollmentChange({ stats }: { stats: TeachingStats }) {
    if (stats.previous_enrollments === 0) {
        return <>Dalam 30 hari terakhir</>;
    }

    const change = Math.round(
        ((stats.new_enrollments - stats.previous_enrollments) /
            stats.previous_enrollments) *
            100,
    );
    const Icon = change >= 0 ? TrendingUp : TrendingDown;

    return (
        <span className="inline-flex items-center gap-1">
            <Icon className="size-3.5" />
            {change >= 0 ? '+' : ''}
            {change}% vs. 30 hari sebelumnya
        </span>
    );
}

function TopCourses({ courses }: { courses: TopCourse[] }) {
    const maxStudents = Math.max(
        1,
        ...courses.map((course) => course.students),
    );

    return (
        <Card className="h-full">
            <CardHeader>
                <CardTitle>Kursus terpopuler</CardTitle>
                <CardDescription>Berdasarkan jumlah peserta</CardDescription>
            </CardHeader>
            <CardContent>
                {courses.length === 0 ? (
                    <EmptyState
                        icon={BookOpen}
                        title="Belum ada peserta"
                        description="Kursus yang memiliki peserta akan diperingkatkan di sini."
                    />
                ) : (
                    <ul className="flex flex-col gap-5">
                        {courses.map((course) => (
                            <li key={course.id} className="flex flex-col gap-2">
                                <div className="flex items-baseline justify-between gap-4 text-sm">
                                    <span className="truncate font-medium">
                                        {course.title}
                                    </span>
                                    <span className="shrink-0 text-muted-foreground tabular-nums">
                                        {course.students} peserta
                                    </span>
                                </div>
                                <div className="h-2 w-full bg-muted">
                                    <div
                                        className="h-full bg-chart-3"
                                        style={{
                                            width: `${(course.students / maxStudents) * 100}%`,
                                        }}
                                    />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {course.average_progress}% rata-rata progres
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function PendingSubmissions({
    submissions,
    total,
}: {
    submissions: TeachingDashboard['pending_submissions'];
    total: number;
}) {
    const getInitials = useInitials();

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    Menunggu penilaian
                    {total > 0 && <Badge variant="secondary">{total}</Badge>}
                </CardTitle>
                <CardDescription>
                    Pengumpulan tugas yang belum dinilai
                </CardDescription>
                <CardAction>
                    <Button
                        variant="ghost"
                        size="sm"
                        nativeButton={false}
                        render={<Link href={gradingIndex()} />}
                    >
                        Lihat semua
                        <ArrowRight />
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                {submissions.length === 0 ? (
                    <EmptyState
                        icon={ClipboardCheck}
                        title="Semua sudah dinilai"
                        description="Tidak ada pengumpulan tugas yang menunggu nilai."
                    />
                ) : (
                    <ul className="divide-y">
                        {submissions.map((submission) => (
                            <li
                                key={submission.id}
                                className="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
                            >
                                <Avatar>
                                    <AvatarFallback>
                                        {getInitials(submission.student)}
                                    </AvatarFallback>
                                </Avatar>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">
                                        {submission.student}
                                        <span className="font-normal text-muted-foreground">
                                            {' '}
                                            mengumpulkan {submission.lesson_title}
                                        </span>
                                    </p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {submission.course_title} ·{' '}
                                        {formatRelativeTime(
                                            submission.submitted_at,
                                        )}
                                    </p>
                                </div>
                                {submission.is_late && (
                                    <Badge variant="destructive">Terlambat</Badge>
                                )}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    nativeButton={false}
                                    render={
                                        <Link
                                            href={submissionsIndex(
                                                submission.assignment_id,
                                            )}
                                        />
                                    }
                                >
                                    Beri Nilai
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
