import { Head, setLayoutProps } from '@inertiajs/react';
import { Download, Table2 } from 'lucide-react';
import { CourseManageHeader } from '@/components/lms/course-manage-header';
import { EmptyState } from '@/components/lms/empty-state';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit } from '@/routes/instructor/courses';
import {
    exportMethod as exportGradebook,
    show,
} from '@/routes/instructor/courses/gradebook';
import type { Course, Gradebook } from '@/types';

type Props = {
    course: Course;
    gradebook?: Gradebook;
};

export default function CourseGradebook({ course, gradebook }: Props) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: edit(course) },
            { title: 'Nilai', href: show(course) },
        ],
    });

    return (
        <>
            <Head title={`Nilai - ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <CourseManageHeader course={course} />

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        Kuis menggunakan nilai percobaan terbaik. Rata-rata
                        dihitung dari nilai yang ada.
                    </p>
                    <Button
                        variant="outline"
                        nativeButton={false}
                        render={<a href={exportGradebook.url(course)} />}
                    >
                        <Download />
                        Ekspor CSV
                    </Button>
                </div>

                {gradebook === undefined ? (
                    <div className="grid gap-2">
                        {Array.from({ length: 5 }, (_, i) => (
                            <Skeleton key={i} className="h-10" />
                        ))}
                    </div>
                ) : gradebook.rows.length === 0 ? (
                    <EmptyState
                        icon={Table2}
                        title="Belum ada peserta"
                        description="Nilai peserta akan muncul di sini setelah peserta mendaftar."
                        className="border"
                    />
                ) : (
                    <div className="overflow-x-auto border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="sticky left-0 z-10 min-w-48 bg-background">
                                        Peserta
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Progres
                                    </TableHead>
                                    {gradebook.columns.map((column) => (
                                        <TableHead
                                            key={column.key}
                                            className="max-w-40 text-right"
                                            title={column.title}
                                        >
                                            <span className="flex items-center justify-end gap-1">
                                                <LessonTypeIcon
                                                    type={column.type}
                                                    className="size-3.5 shrink-0"
                                                />
                                                <span className="truncate">
                                                    {column.title}
                                                </span>
                                            </span>
                                        </TableHead>
                                    ))}
                                    <TableHead className="text-right">
                                        Rata-rata
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {gradebook.rows.map((row) => (
                                    <TableRow key={row.user.id}>
                                        <TableCell className="sticky left-0 z-10 bg-background">
                                            <div className="grid">
                                                <span className="font-medium">
                                                    {row.user.name}
                                                </span>
                                                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                    {row.user.participant_id && (
                                                        <span className="font-mono font-semibold text-primary">
                                                            {row.user.participant_id}
                                                        </span>
                                                    )}
                                                    {row.user.participant_id && <span>·</span>}
                                                    <span>{row.status}</span>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {row.progress}%
                                        </TableCell>
                                        {gradebook.columns.map((column) => {
                                            const cell = row.cells[column.key];

                                            return (
                                                <TableCell
                                                    key={column.key}
                                                    className={cn(
                                                        'text-right tabular-nums',
                                                        cell.state ===
                                                            'missing' &&
                                                            'text-muted-foreground',
                                                        cell.state ===
                                                            'pending' &&
                                                            'text-xs text-amber-600 dark:text-amber-400',
                                                    )}
                                                >
                                                    {cell.label}
                                                </TableCell>
                                            );
                                        })}
                                        <TableCell className="text-right font-semibold tabular-nums">
                                            {row.average === null
                                                ? '—'
                                                : `${row.average}%`}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
        </>
    );
}
