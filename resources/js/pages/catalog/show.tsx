import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    CheckCircle2,
    Clock,
    Eye,
    ImageIcon,
    ListOrdered,
    PlayCircle,
    Settings,
    Users,
} from 'lucide-react';
import { store as enroll } from '@/actions/App/Http/Controllers/EnrollmentController';
import { CourseReviews } from '@/components/lms/course-reviews';
import { EnrollByCodeDialog } from '@/components/lms/enroll-by-code-dialog';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { RichTextContent } from '@/components/lms/rich-text-content';
import { StarRating } from '@/components/lms/star-rating';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { FieldError } from '@/components/ui/field';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useInitials } from '@/hooks/use-initials';
import { formatDate, formatDuration } from '@/lib/format';
import { login } from '@/routes';
import { index, show } from '@/routes/catalog';
import { edit as manageCourse } from '@/routes/instructor/courses';
import { lesson as learnLesson, show as learnShow } from '@/routes/learn';
import type {
    CatalogCourse,
    CourseReview,
    Enrollment,
    ReviewEligibility,
    User,
} from '@/types';

type Props = {
    course: CatalogCourse;
    enrollment: Enrollment | null;
    canEnroll: boolean;
    canManage: boolean;
    reviews?: CourseReview[];
    myReview: CourseReview | null;
    reviewEligibility: ReviewEligibility | null;
};

export default function CatalogShow({
    course,
    enrollment,
    canEnroll,
    canManage,
    reviews,
    myReview,
    reviewEligibility,
}: Props) {
    const getInitials = useInitials();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Jelajahi Kursus', href: index() },
            { title: course.title, href: show(course.slug) },
        ],
    });

    const curriculum = course.curriculum ?? [];

    return (
        <>
            <Head title={course.title} />

            <div className="grid gap-8 p-4 lg:grid-cols-3">
                <div className="grid content-start gap-6 lg:col-span-2">
                    <div className="grid gap-3">
                        <div className="flex flex-wrap gap-1">
                            {course.category && (
                                <Badge variant="secondary">
                                    {course.category.name}
                                </Badge>
                            )}
                            <Badge variant="outline">
                                {course.level_label}
                            </Badge>
                            {course.visibility === 'private' && (
                                <Badge variant="outline">Privat</Badge>
                            )}
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">
                            {course.title}
                        </h1>
                        {course.summary && (
                            <p className="text-muted-foreground">
                                {course.summary}
                            </p>
                        )}
                        <div className="flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                            {course.instructor && (
                                <span className="flex items-center gap-2">
                                    <Avatar className="size-6">
                                        <AvatarImage
                                            src={
                                                course.instructor.avatar ??
                                                undefined
                                            }
                                            alt=""
                                        />
                                        <AvatarFallback className="text-[10px]">
                                            {getInitials(
                                                course.instructor.name,
                                            )}
                                        </AvatarFallback>
                                    </Avatar>
                                    {course.instructor.name}
                                </span>
                            )}
                            {course.rating_average != null && (
                                <span className="flex items-center gap-1">
                                    <span className="font-semibold text-foreground tabular-nums">
                                        {course.rating_average.toLocaleString(
                                            'en-US',
                                        )}
                                    </span>
                                    <StarRating value={course.rating_average} />
                                    ({course.reviews_count ?? 0} ulasan)
                                </span>
                            )}
                            <span className="flex items-center gap-1">
                                <BookOpen className="size-4" />
                                {course.lessons_count ?? 0} pelajaran
                            </span>
                            {(course.duration_minutes ?? 0) > 0 && (
                                <span className="flex items-center gap-1">
                                    <Clock className="size-4" />
                                    {formatDuration(
                                        course.duration_minutes ?? 0,
                                    )}
                                </span>
                            )}
                            <span className="flex items-center gap-1">
                                <Users className="size-4" />
                                {course.students_count ?? 0} peserta
                            </span>
                        </div>
                    </div>

                    <Tabs defaultValue="overview">
                        <TabsList>
                            <TabsTrigger value="overview">Ringkasan</TabsTrigger>
                            <TabsTrigger value="curriculum">
                                Kurikulum
                            </TabsTrigger>
                            <TabsTrigger value="instructor">
                                Instruktur
                            </TabsTrigger>
                            <TabsTrigger value="reviews">
                                Ulasan ({course.reviews_count ?? 0})
                            </TabsTrigger>
                        </TabsList>

                        <TabsContent value="overview" className="pt-4">
                            {course.description ? (
                                <RichTextContent html={course.description} />
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Belum ada deskripsi.
                                </p>
                            )}
                        </TabsContent>

                        <TabsContent
                            value="curriculum"
                            className="grid gap-3 pt-4"
                        >
                            {course.is_sequential && (
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <ListOrdered className="size-4" />
                                    Pelajaran harus diselesaikan secara berurutan.
                                </p>
                            )}
                            <Accordion
                                multiple
                                defaultValue={curriculum.map((s) => s.id)}
                                className="border"
                            >
                                {curriculum.map((section, sectionIndex) => (
                                    <AccordionItem
                                        key={section.id}
                                        value={section.id}
                                    >
                                        <AccordionTrigger className="px-4">
                                            <span className="flex flex-1 items-center justify-between gap-2">
                                                <span>
                                                    Bagian {sectionIndex + 1}:{' '}
                                                    {section.title}
                                                </span>
                                                <span className="text-xs font-normal text-muted-foreground">
                                                    {section.lessons.length} pelajaran
                                                </span>
                                            </span>
                                        </AccordionTrigger>
                                        <AccordionContent>
                                            <ul className="divide-y border-t">
                                                {section.lessons.map(
                                                    (lesson) => (
                                                        <li
                                                            key={lesson.id}
                                                            className="flex items-center gap-3 px-4 py-2 text-sm"
                                                        >
                                                            <LessonTypeIcon
                                                                type={
                                                                    lesson.type
                                                                }
                                                                className="size-4 shrink-0 text-muted-foreground"
                                                            />
                                                            <span className="flex-1">
                                                                {lesson.title}
                                                            </span>
                                                            {lesson.is_preview && (
                                                                <Link
                                                                    href={learnLesson(
                                                                        {
                                                                            course: course.slug,
                                                                            lesson: lesson.id,
                                                                        },
                                                                    )}
                                                                >
                                                                    <Badge variant="secondary">
                                                                        <Eye />
                                                                        Lihat pratinjau
                                                                    </Badge>
                                                                </Link>
                                                            )}
                                                            {lesson.duration_minutes && (
                                                                <span className="text-xs text-muted-foreground">
                                                                    {
                                                                        lesson.duration_minutes
                                                                    }{' '}
                                                                    menit
                                                                </span>
                                                            )}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        </AccordionContent>
                                    </AccordionItem>
                                ))}
                            </Accordion>
                        </TabsContent>

                        <TabsContent value="instructor" className="pt-4">
                            {course.instructor && (
                                <div className="flex gap-4">
                                    <Avatar className="size-12">
                                        <AvatarImage
                                            src={
                                                course.instructor.avatar ??
                                                undefined
                                            }
                                            alt=""
                                        />
                                        <AvatarFallback>
                                            {getInitials(
                                                course.instructor.name,
                                            )}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div className="grid gap-1">
                                        <p className="font-medium">
                                            {course.instructor.name}
                                        </p>
                                        <p className="text-sm whitespace-pre-line text-muted-foreground">
                                            {course.instructor.bio ??
                                                'Instruktur belum menambahkan bio.'}
                                        </p>
                                    </div>
                                </div>
                            )}
                        </TabsContent>

                        <TabsContent value="reviews" className="pt-4">
                            <CourseReviews
                                courseSlug={course.slug}
                                ratingAverage={course.rating_average ?? null}
                                reviewsCount={course.reviews_count ?? 0}
                                reviews={reviews}
                                myReview={myReview}
                                eligibility={reviewEligibility}
                            />
                        </TabsContent>
                    </Tabs>
                </div>

                <div className="lg:sticky lg:top-4 lg:self-start">
                    <Card className="overflow-hidden pt-0">
                        <div className="flex aspect-video items-center justify-center bg-muted">
                            {course.thumbnail_url ? (
                                <img
                                    src={course.thumbnail_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <ImageIcon className="size-8 text-muted-foreground" />
                            )}
                        </div>
                        <CardContent className="grid gap-4">
                            <EnrollmentAction
                                course={course}
                                enrollment={enrollment}
                                canEnroll={canEnroll}
                                canManage={canManage}
                            />
                            {(course.starts_at || course.ends_at) && (
                                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                    <CalendarDays className="size-4" />
                                    {formatDate(course.starts_at)} –{' '}
                                    {formatDate(course.ends_at)}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function EnrollmentAction({
    course,
    enrollment,
    canEnroll,
    canManage,
}: Pick<Props, 'course' | 'enrollment' | 'canEnroll' | 'canManage'>) {
    const { auth, errors } = usePage().props as {
        auth: { user: User | null };
        errors: Record<string, string>;
    };

    if (canManage) {
        return (
            <div className="grid gap-2">
                <Button
                    nativeButton={false}
                    render={<Link href={manageCourse(course.id)} />}
                >
                    <Settings />
                    Kelola kursus
                </Button>
                <Button
                    variant="outline"
                    nativeButton={false}
                    render={<Link href={learnShow(course.slug)} />}
                >
                    <Eye />
                    Pratinjau pelajaran
                </Button>
            </div>
        );
    }

    if (enrollment) {
        return (
            <div className="grid gap-3">
                <p className="flex items-center gap-2 text-sm font-medium">
                    <CheckCircle2 className="size-4 text-primary" />
                    {enrollment.status === 'completed'
                        ? 'Anda telah menyelesaikan kursus ini'
                        : 'Anda telah terdaftar di kursus ini'}
                </p>
                <div className="grid gap-1">
                    <Progress value={enrollment.progress_percent} />
                    <p className="text-xs text-muted-foreground">
                        Progres {enrollment.progress_percent}%
                    </p>
                </div>
                <Button
                    nativeButton={false}
                    render={<Link href={learnShow(course.slug)} />}
                >
                    <PlayCircle />
                    {enrollment.progress_percent > 0
                        ? 'Lanjutkan belajar'
                        : 'Mulai belajar'}
                </Button>
            </div>
        );
    }

    if (!auth.user) {
        return (
            <Button nativeButton={false} render={<Link href={login()} />}>
                Masuk untuk mendaftar
            </Button>
        );
    }

    if (!canEnroll) {
        return (
            <p className="text-sm text-muted-foreground">
                Hanya akun peserta yang dapat mendaftar kursus.
            </p>
        );
    }

    if (course.visibility === 'private') {
        return (
            <div className="grid gap-2">
                <p className="text-sm text-muted-foreground">
                    Kursus ini bersifat privat. Gunakan kode pendaftaran dari
                    instruktur.
                </p>
                <EnrollByCodeDialog trigger={<Button />} />
            </div>
        );
    }

    return (
        <Form {...enroll.form(course.slug)} className="grid gap-2">
            {({ processing }) => (
                <>
                    <Button type="submit" disabled={processing}>
                        Daftar kursus
                    </Button>
                    <FieldError>{errors.enrollment}</FieldError>
                </>
            )}
        </Form>
    );
}
