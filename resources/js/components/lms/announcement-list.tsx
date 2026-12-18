import { Megaphone, Pin } from 'lucide-react';
import { EmptyState } from '@/components/lms/empty-state';
import { RichTextContent } from '@/components/lms/rich-text-content';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import { formatDateTime } from '@/lib/format';
import type { Announcement } from '@/types';

/**
 * Course announcements as students read them; `undefined` while the deferred prop loads.
 */
export function AnnouncementList({
    announcements,
}: {
    announcements?: Announcement[];
}) {
    if (!announcements) {
        return (
            <div className="grid gap-4" aria-busy="true">
                {[0, 1].map((item) => (
                    <div key={item} className="grid gap-2 border p-4">
                        <Skeleton className="h-5 w-1/2" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-4 w-3/4" />
                    </div>
                ))}
            </div>
        );
    }

    if (announcements.length === 0) {
        return (
            <EmptyState
                icon={Megaphone}
                title="No announcements yet"
                description="Announcements from the instructor will appear here."
                className="border"
            />
        );
    }

    return (
        <div className="grid gap-4">
            {announcements.map((announcement) => (
                <article
                    key={announcement.id}
                    className="grid gap-2 border p-4"
                >
                    <div className="grid gap-1">
                        <h3 className="flex flex-wrap items-center gap-2 font-semibold">
                            {announcement.title}
                            {announcement.is_pinned && (
                                <Badge variant="secondary">
                                    <Pin />
                                    Pinned
                                </Badge>
                            )}
                        </h3>
                        <p className="text-xs text-muted-foreground">
                            {announcement.author?.name} ·{' '}
                            {formatDateTime(announcement.created_at)}
                        </p>
                    </div>
                    <RichTextContent html={announcement.body} />
                </article>
            ))}
        </div>
    );
}
