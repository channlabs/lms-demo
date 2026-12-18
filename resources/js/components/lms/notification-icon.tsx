import {
    Award,
    Bell,
    ClipboardCheck,
    Megaphone,
    MessageSquare,
    UserPlus,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { AppNotification } from '@/types';

const icons: Record<NonNullable<AppNotification['kind']>, LucideIcon> = {
    enrollment: UserPlus,
    announcement: Megaphone,
    submission: ClipboardCheck,
    grade: Award,
    comment: MessageSquare,
};

export function NotificationIcon({
    kind,
    className,
}: {
    kind: AppNotification['kind'];
    className?: string;
}) {
    const Icon = (kind && icons[kind]) || Bell;

    return (
        <span
            className={cn(
                'flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground',
                className,
            )}
        >
            <Icon className="size-4" />
        </span>
    );
}
