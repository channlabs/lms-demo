import type { LucideIcon, LucideProps } from 'lucide-react';
import {
    ClipboardList,
    FileText,
    ListChecks,
    Paperclip,
    PlayCircle,
} from 'lucide-react';
import type { LessonType } from '@/types';

const icons: Record<LessonType, LucideIcon> = {
    video: PlayCircle,
    text: FileText,
    file: Paperclip,
    quiz: ListChecks,
    assignment: ClipboardList,
};

export function LessonTypeIcon({
    type,
    ...props
}: LucideProps & { type: LessonType }) {
    const Icon = icons[type];

    return <Icon aria-hidden {...props} />;
}
