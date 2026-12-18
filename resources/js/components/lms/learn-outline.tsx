import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle, Lock } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { cn } from '@/lib/utils';
import { lesson as learnLesson } from '@/routes/learn';
import type { OutlineSection } from '@/types';

type LearnOutlineProps = {
    courseSlug: string;
    sections: OutlineSection[];
    currentLessonId: number;
    onNavigate?: () => void;
};

export function LearnOutline({
    courseSlug,
    sections,
    currentLessonId,
    onNavigate,
}: LearnOutlineProps) {
    const navRef = useRef<HTMLElement>(null);

    useEffect(() => {
        navRef.current
            ?.querySelector('[aria-current="page"]')
            ?.scrollIntoView({ block: 'nearest' });
    }, [currentLessonId]);

    return (
        <nav ref={navRef} aria-label="Lesson list" className="grid gap-4 py-4">
            {sections.map((section, sectionIndex) => (
                <div key={section.id} className="grid gap-1">
                    <p className="px-4 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                        Section {sectionIndex + 1}: {section.title}
                    </p>
                    <ul>
                        {section.lessons.map((lesson) => {
                            const isCurrent = lesson.id === currentLessonId;
                            const StatusIcon = lesson.is_locked
                                ? Lock
                                : lesson.is_completed
                                  ? CheckCircle2
                                  : Circle;

                            const content = (
                                <>
                                    <StatusIcon
                                        className={cn(
                                            'size-4 shrink-0',
                                            lesson.is_completed &&
                                                !lesson.is_locked
                                                ? 'text-primary'
                                                : 'text-muted-foreground',
                                        )}
                                    />
                                    <span className="line-clamp-2 min-w-0 flex-1">
                                        {lesson.title}
                                    </span>
                                    <LessonTypeIcon
                                        type={lesson.type}
                                        className="size-3.5 shrink-0 text-muted-foreground"
                                    />
                                </>
                            );

                            return (
                                <li key={lesson.id}>
                                    {lesson.is_locked ? (
                                        <span
                                            className="flex cursor-not-allowed items-center gap-2 px-4 py-2 text-sm text-muted-foreground/70"
                                            title="Complete the previous lesson to unlock this lesson"
                                        >
                                            {content}
                                        </span>
                                    ) : (
                                        <Link
                                            href={learnLesson({
                                                course: courseSlug,
                                                lesson: lesson.id,
                                            })}
                                            preserveScroll
                                            onClick={onNavigate}
                                            aria-current={
                                                isCurrent ? 'page' : undefined
                                            }
                                            className={cn(
                                                'flex items-center gap-2 border-l-2 px-4 py-2 text-sm transition-colors hover:bg-muted',
                                                isCurrent
                                                    ? 'border-primary bg-muted font-medium'
                                                    : 'border-transparent',
                                            )}
                                        >
                                            {content}
                                        </Link>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
