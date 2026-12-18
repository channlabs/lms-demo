import { Link } from '@inertiajs/react';
import { BookOpen, Clock, ImageIcon, Users } from 'lucide-react';
import type { ReactNode } from 'react';
import { StarRating } from '@/components/lms/star-rating';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { formatDuration } from '@/lib/format';
import { show } from '@/routes/catalog';
import type { CatalogCourse } from '@/types';

type CourseCardProps = {
    course: CatalogCourse;
    /** Shows a progress bar instead of course stats, for enrolled students. */
    progress?: number;
    footer?: ReactNode;
};

export function CourseCard({ course, progress, footer }: CourseCardProps) {
    return (
        <article className="group flex flex-col overflow-hidden border bg-card transition-colors hover:border-foreground/30">
            <Link href={show(course.slug)} prefetch className="flex flex-col">
                <div className="flex aspect-video items-center justify-center overflow-hidden bg-muted">
                    {course.thumbnail_url ? (
                        <img
                            src={course.thumbnail_url}
                            alt=""
                            loading="lazy"
                            className="size-full object-cover transition-transform group-hover:scale-[1.02]"
                        />
                    ) : (
                        <ImageIcon className="size-8 text-muted-foreground" />
                    )}
                </div>
                <div className="grid gap-2 p-4">
                    <div className="flex flex-wrap items-center gap-1">
                        {course.category && (
                            <Badge variant="secondary">
                                {course.category.name}
                            </Badge>
                        )}
                        <Badge variant="outline">{course.level_label}</Badge>
                    </div>
                    <h3 className="line-clamp-2 font-semibold">
                        {course.title}
                    </h3>
                    {course.instructor && (
                        <p className="text-xs text-muted-foreground">
                            {course.instructor.name}
                        </p>
                    )}
                    {course.rating_average != null && (
                        <p className="flex items-center gap-1 text-xs">
                            <span className="font-semibold tabular-nums">
                                {course.rating_average.toLocaleString('en-US')}
                            </span>
                            <StarRating value={course.rating_average} />
                            <span className="text-muted-foreground">
                                ({course.reviews_count ?? 0})
                            </span>
                        </p>
                    )}
                    {course.summary && progress === undefined && (
                        <p className="line-clamp-2 text-sm text-muted-foreground">
                            {course.summary}
                        </p>
                    )}
                </div>
            </Link>

            <div className="mt-auto grid gap-3 px-4 pb-4">
                {progress === undefined ? (
                    <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                        <span className="flex items-center gap-1">
                            <BookOpen className="size-3.5" />
                            {course.lessons_count ?? 0} pelajaran
                        </span>
                        {(course.duration_minutes ?? 0) > 0 && (
                            <span className="flex items-center gap-1">
                                <Clock className="size-3.5" />
                                {formatDuration(course.duration_minutes ?? 0)}
                            </span>
                        )}
                        <span className="flex items-center gap-1">
                            <Users className="size-3.5" />
                            {course.students_count ?? 0} peserta
                        </span>
                    </div>
                ) : (
                    <div className="grid gap-1">
                        <div className="flex justify-between text-xs text-muted-foreground">
                            <span>Progres</span>
                            <span className="tabular-nums">{progress}%</span>
                        </div>
                        <Progress value={progress} />
                    </div>
                )}
                {footer}
            </div>
        </article>
    );
}
