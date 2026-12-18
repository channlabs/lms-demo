import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Eye,
    ListTree,
    Lock,
    Megaphone,
    MessageSquare,
    PanelLeftClose,
    PanelLeftOpen,
} from 'lucide-react';
import { useState } from 'react';
import { AnnouncementList } from '@/components/lms/announcement-list';
import { AssignmentPanel } from '@/components/lms/assignment-panel';
import { LearnOutline } from '@/components/lms/learn-outline';
import { LessonDiscussion } from '@/components/lms/lesson-discussion';
import { LessonPlayer } from '@/components/lms/lesson-player';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { NotificationBell } from '@/components/lms/notification-bell';
import { QuizIntro } from '@/components/lms/quiz-intro';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { ScrollArea } from '@/components/ui/scroll-area';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';
import { show as catalogShow } from '@/routes/catalog';
import { lesson as learnLesson } from '@/routes/learn';
import { store as completeLesson } from '@/routes/lessons/completion';
import type {
    Announcement,
    AssignmentSummary,
    DiscussionComment,
    Enrollment,
    Lesson,
    LessonNavigationItem,
    OutlineSection,
    QuizSummary,
} from '@/types';

type Props = {
    course: { id: number; title: string; slug: string; is_sequential: boolean };
    outline: OutlineSection[];
    lesson: Lesson;
    previousLesson: LessonNavigationItem | null;
    nextLesson: LessonNavigationItem | null;
    enrollment: Enrollment | null;
    isCompleted: boolean;
    canComplete: boolean;
    isPreviewMode: boolean;
    quiz: QuizSummary | null;
    assignment: AssignmentSummary | null;
    commentsCount: number;
    canComment: boolean;
    discussion?: { data: DiscussionComment[] };
    announcements?: Announcement[];
};

export default function LearnLesson({
    course,
    outline,
    lesson,
    previousLesson,
    nextLesson,
    enrollment,
    isCompleted,
    canComplete,
    isPreviewMode,
    quiz,
    assignment,
    commentsCount,
    canComment,
    discussion,
    announcements,
}: Props) {
    const { url } = usePage();
    const [outlineOpen, setOutlineOpen] = useState(false);
    const [sidebarOpen, setSidebarOpen] = useState(true);
    const isMobile = useIsMobile();
    const initialTab =
        new URLSearchParams(url.split('?')[1] ?? '').get('tab') ===
        'announcements'
            ? 'announcements'
            : 'discussion';
    const [completing, setCompleting] = useState(false);

    const totalLessons = outline.reduce((sum, s) => sum + s.lessons.length, 0);

    function markComplete(): void {
        router
            .optimistic<Props>((props) => {
                const sections = props.outline.map((section) => ({
                    ...section,
                    lessons: section.lessons.map((item) =>
                        item.id === lesson.id
                            ? { ...item, is_completed: true }
                            : item,
                    ),
                }));
                const completedCount = sections.reduce(
                    (sum, s) =>
                        sum + s.lessons.filter((l) => l.is_completed).length,
                    0,
                );

                return {
                    isCompleted: true,
                    outline: sections,
                    enrollment: props.enrollment && {
                        ...props.enrollment,
                        progress_percent: Math.floor(
                            (completedCount / Math.max(totalLessons, 1)) * 100,
                        ),
                    },
                };
            })
            .visit(completeLesson(lesson.id), {
                preserveScroll: true,
                onStart: () => setCompleting(true),
                onFinish: () => setCompleting(false),
            });
    }

    const outlineNav = (
        <LearnOutline
            courseSlug={course.slug}
            sections={outline}
            currentLessonId={lesson.id}
            onNavigate={() => setOutlineOpen(false)}
        />
    );

    return (
        <>
            <Head title={`${lesson.title} - ${course.title}`} />

            <div className="flex h-svh flex-col bg-background">
                <header className="flex h-14 shrink-0 items-center gap-3 border-b px-3">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Back to course page"
                        nativeButton={false}
                        render={<Link href={catalogShow(course.slug)} />}
                    >
                        <ArrowLeft />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={
                            isMobile || !sidebarOpen
                                ? 'Show lesson list'
                                : 'Hide lesson list'
                        }
                        aria-expanded={isMobile ? outlineOpen : sidebarOpen}
                        onClick={() =>
                            isMobile
                                ? setOutlineOpen(true)
                                : setSidebarOpen((open) => !open)
                        }
                    >
                        {isMobile ? (
                            <ListTree />
                        ) : sidebarOpen ? (
                            <PanelLeftClose />
                        ) : (
                            <PanelLeftOpen />
                        )}
                    </Button>
                    <Sheet
                        open={isMobile && outlineOpen}
                        onOpenChange={setOutlineOpen}
                    >
                        <SheetContent
                            side="left"
                            className="w-[85vw] max-w-80 gap-0 p-0"
                        >
                            <SheetHeader className="gap-3 border-b">
                                <SheetTitle className="pr-6">
                                    {course.title}
                                </SheetTitle>
                                {enrollment && (
                                    <div className="flex items-center gap-2">
                                        <Progress
                                            value={enrollment.progress_percent}
                                            className="flex-1"
                                            aria-label="Course progress"
                                        />
                                        <span className="text-xs text-muted-foreground tabular-nums">
                                            {enrollment.progress_percent}%
                                        </span>
                                    </div>
                                )}
                            </SheetHeader>
                            <ScrollArea className="min-h-0 flex-1">
                                {outlineNav}
                            </ScrollArea>
                        </SheetContent>
                    </Sheet>
                    <p className="min-w-0 flex-1 truncate text-sm font-semibold">
                        {course.title}
                    </p>
                    {enrollment && (
                        <div className="hidden w-48 items-center gap-2 sm:flex">
                            <Progress
                                value={enrollment.progress_percent}
                                className="flex-1"
                            />
                            <span className="w-9 text-right text-xs tabular-nums">
                                {enrollment.progress_percent}%
                            </span>
                        </div>
                    )}
                    <NotificationBell />
                </header>

                <div className="flex min-h-0 flex-1">
                    <aside
                        className={cn(
                            'hidden w-72 shrink-0 border-r xl:w-80',
                            sidebarOpen && 'md:block',
                        )}
                    >
                        <ScrollArea className="h-full">{outlineNav}</ScrollArea>
                    </aside>

                    <ScrollArea className="min-w-0 flex-1">
                        <main className="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-8">
                            {isPreviewMode && (
                                <Alert>
                                    <Eye />
                                    <AlertTitle>Mode pratinjau</AlertTitle>
                                    <AlertDescription>
                                        Progres tidak dicatat karena Anda belum
                                        terdaftar sebagai peserta di kursus
                                        ini.
                                    </AlertDescription>
                                </Alert>
                            )}

                            <div className="grid gap-2">
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <LessonTypeIcon
                                        type={lesson.type}
                                        className="size-4"
                                    />
                                    {lesson.type_label}
                                    {lesson.duration_minutes && (
                                        <span>
                                            · {lesson.duration_minutes} menit
                                        </span>
                                    )}
                                    {isCompleted && (
                                        <Badge variant="secondary">
                                            <CheckCircle2 />
                                            Selesai
                                        </Badge>
                                    )}
                                </div>
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {lesson.title}
                                </h1>
                            </div>

                            <LessonPlayer lesson={lesson} />

                            {quiz && <QuizIntro quiz={quiz} />}
                            {assignment && (
                                <AssignmentPanel assignment={assignment} />
                            )}

                            <div className="flex flex-col-reverse gap-2 border-t pt-6 sm:flex-row sm:items-center sm:justify-between">
                                <LessonNavButton
                                    courseSlug={course.slug}
                                    item={previousLesson}
                                    direction="previous"
                                />

                                {canComplete && (
                                    <Button
                                        variant={
                                            isCompleted ? 'outline' : 'default'
                                        }
                                        disabled={isCompleted || completing}
                                        onClick={markComplete}
                                    >
                                        {completing ? (
                                             <Spinner />
                                        ) : (
                                            <CheckCircle2 />
                                        )}
                                        {isCompleted
                                            ? 'Selesai'
                                            : 'Tandai selesai'}
                                    </Button>
                                )}

                                <LessonNavButton
                                    courseSlug={course.slug}
                                    item={nextLesson}
                                    direction="next"
                                />
                            </div>

                            <Tabs defaultValue={initialTab} className="gap-4">
                                <TabsList>
                                    <TabsTrigger value="discussion">
                                        <MessageSquare />
                                        Diskusi ({commentsCount})
                                    </TabsTrigger>
                                    <TabsTrigger value="announcements">
                                        <Megaphone />
                                        Pengumuman
                                    </TabsTrigger>
                                </TabsList>
                                <TabsContent value="discussion">
                                    <LessonDiscussion
                                        lessonId={lesson.id}
                                        discussion={discussion}
                                        canComment={canComment}
                                    />
                                </TabsContent>
                                <TabsContent value="announcements">
                                    <AnnouncementList
                                        announcements={announcements}
                                    />
                                </TabsContent>
                            </Tabs>
                        </main>
                    </ScrollArea>
                </div>
            </div>
        </>
    );
}

function LessonNavButton({
    courseSlug,
    item,
    direction,
}: {
    courseSlug: string;
    item: LessonNavigationItem | null;
    direction: 'previous' | 'next';
}) {
    const label = direction === 'previous' ? 'Sebelumnya' : 'Berikutnya';

    if (!item) {
        return <span className="hidden sm:block sm:w-32" />;
    }

    if (item.is_locked) {
        return (
            <Button
                variant="outline"
                disabled
                title="Selesaikan pelajaran ini terlebih dahulu"
            >
                <Lock />
                {label}
            </Button>
        );
    }

    return (
        <Button
            variant="outline"
            nativeButton={false}
            render={
                <Link
                    href={learnLesson({ course: courseSlug, lesson: item.id })}
                    preserveScroll
                />
            }
        >
            {direction === 'previous' && <ChevronLeft />}
            {label}
            {direction === 'next' && <ChevronRight />}
        </Button>
    );
}
