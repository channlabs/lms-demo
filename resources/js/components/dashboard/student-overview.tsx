import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    CalendarClock,
    CircleCheck,
    Compass,
    GraduationCap,
    ImageIcon,
    Target,
} from 'lucide-react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { EmptyState } from '@/components/lms/empty-state';
import { StatCard } from '@/components/lms/stat-card';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ChartConfig } from '@/components/ui/chart';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import { Progress } from '@/components/ui/progress';
import { formatDateTime, formatDay, formatRelativeTime } from '@/lib/format';
import { index as catalogIndex } from '@/routes/catalog';
import { lesson as learnLesson, show as learnShow } from '@/routes/learn';
import { index as studentCoursesIndex } from '@/routes/student/courses';
import type { StudentDashboard } from '@/types';

const activityConfig = {
    lessons: { label: 'Pelajaran', color: 'var(--chart-3)' },
} satisfies ChartConfig;

export function StudentOverview({ data }: { data: StudentDashboard }) {
    const { stats } = data;

    return (
        <div className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    title="Kursus sedang dipelajari"
                    icon={BookOpen}
                    value={stats.in_progress}
                    description={`${stats.completed} selesai`}
                />
                <StatCard
                    title="Pelajaran selesai"
                    icon={CircleCheck}
                    value={stats.lessons_completed}
                    description={`${stats.lessons_this_week} dalam 7 hari terakhir`}
                />
                <StatCard
                    title="Rata-rata nilai kuis"
                    icon={Target}
                    value={
                        stats.average_quiz_score === null
                            ? '-'
                            : `${Math.round(stats.average_quiz_score)}%`
                    }
                    description={
                        stats.average_quiz_score === null
                            ? 'Belum ada kuis yang dikerjakan'
                            : 'Dari semua percobaan yang selesai'
                    }
                />
                <StatCard
                    title="Batas waktu mendatang"
                    icon={CalendarClock}
                    value={stats.upcoming_deadlines}
                    description="Tugas yang belum dikumpulkan"
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-7">
                <div className="lg:col-span-4">
                    <LearningActivity activity={data.activity} />
                </div>
                <div className="lg:col-span-3">
                    <Deadlines deadlines={data.deadlines} />
                </div>
            </div>

            <ContinueLearning items={data.continue_learning} />
        </div>
    );
}

function LearningActivity({
    activity,
}: {
    activity: StudentDashboard['activity'];
}) {
    const total = activity.reduce((sum, day) => sum + day.lessons, 0);

    return (
        <Card className="h-full">
            <CardHeader>
                <CardTitle>Aktivitas belajar</CardTitle>
                <CardDescription>
                    {total} pelajaran selesai dalam {activity.length} hari terakhir
                </CardDescription>
            </CardHeader>
            <CardContent>
                {total === 0 ? (
                    <EmptyState
                        icon={GraduationCap}
                        title="Belum ada aktivitas"
                        description="Selesaikan pelajaran untuk memulai catatan aktivitas Anda."
                        className="h-[260px]"
                    />
                ) : (
                    <ChartContainer
                        config={activityConfig}
                        className="aspect-auto h-[260px] w-full"
                    >
                        <BarChart
                            data={activity}
                            margin={{ left: -20, right: 8, top: 8 }}
                        >
                            <CartesianGrid vertical={false} />
                            <XAxis
                                dataKey="date"
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                minTickGap={24}
                                tickFormatter={formatDay}
                            />
                            <YAxis
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                allowDecimals={false}
                            />
                            <ChartTooltip
                                content={
                                    <ChartTooltipContent
                                        labelFormatter={(value) =>
                                            formatDay(String(value))
                                        }
                                    />
                                }
                            />
                            <Bar
                                dataKey="lessons"
                                fill="var(--color-lessons)"
                                maxBarSize={24}
                            />
                        </BarChart>
                    </ChartContainer>
                )}
            </CardContent>
        </Card>
    );
}

function Deadlines({
    deadlines,
}: {
    deadlines: StudentDashboard['deadlines'];
}) {
    return (
        <Card className="h-full">
            <CardHeader>
                <CardTitle>Batas waktu mendatang</CardTitle>
                <CardDescription>Tugas yang harus segera dikumpulkan</CardDescription>
            </CardHeader>
            <CardContent>
                {deadlines.length === 0 ? (
                    <EmptyState
                        icon={CalendarClock}
                        title="Tidak ada tugas mendesak"
                        description="Anda tidak memiliki tugas yang belum dikumpulkan dengan batas waktu."
                    />
                ) : (
                    <ul className="divide-y">
                        {deadlines.map((deadline) => (
                            <li
                                key={deadline.id}
                                className="py-3 first:pt-0 last:pb-0"
                            >
                                <Link
                                    href={learnLesson({
                                        course: deadline.course_slug,
                                        lesson: deadline.lesson_id,
                                    })}
                                    className="group flex items-center gap-3"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium group-hover:underline">
                                            {deadline.lesson_title}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {deadline.course_title}
                                        </p>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <p className="text-sm font-medium">
                                            {formatRelativeTime(
                                                deadline.due_at,
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(deadline.due_at)}
                                        </p>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function ContinueLearning({
    items,
}: {
    items: StudentDashboard['continue_learning'];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Lanjutkan belajar</CardTitle>
                <CardDescription>Lanjutkan dari bagian terakhir yang Anda pelajari</CardDescription>
                <CardAction>
                    <Button
                        variant="ghost"
                        size="sm"
                        nativeButton={false}
                        render={<Link href={studentCoursesIndex()} />}
                    >
                        Kursus saya
                        <ArrowRight />
                    </Button>
                </CardAction>
            </CardHeader>
            <CardContent>
                {items.length === 0 ? (
                    <EmptyState
                        icon={Compass}
                        title="Tidak ada kursus yang sedang dipelajari"
                        description="Temukan kursus yang Anda minati dan mulailah belajar."
                        action={
                            <Button
                                nativeButton={false}
                                render={<Link href={catalogIndex()} />}
                            >
                                Jelajahi kursus
                            </Button>
                        }
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {items.map((item) => (
                            <Link
                                key={item.id}
                                href={learnShow(item.course.slug)}
                                className="group flex flex-col overflow-hidden border transition-colors hover:bg-muted/50"
                            >
                                <div className="flex aspect-video items-center justify-center overflow-hidden bg-muted">
                                    {item.course.thumbnail_url ? (
                                        <img
                                            src={item.course.thumbnail_url}
                                            alt=""
                                            loading="lazy"
                                            className="size-full object-cover transition-transform group-hover:scale-[1.02]"
                                        />
                                    ) : (
                                        <ImageIcon className="size-8 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="flex flex-1 flex-col gap-3 p-4">
                                    <div className="min-w-0">
                                        <p className="line-clamp-2 text-sm font-medium">
                                            {item.course.title}
                                        </p>
                                        <p className="mt-1 truncate text-xs text-muted-foreground">
                                            {item.last_lesson_title
                                                ? `Terakhir: ${item.last_lesson_title}`
                                                : `${item.lessons_count} pelajaran`}
                                        </p>
                                    </div>
                                    <div className="mt-auto flex items-center gap-3">
                                        <Progress
                                            value={item.progress}
                                            className="flex-1"
                                            aria-label={`Progres ${item.course.title}`}
                                        />
                                        <span className="text-xs text-muted-foreground tabular-nums">
                                            {item.progress}%
                                        </span>
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
