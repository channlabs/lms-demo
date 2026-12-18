import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { markAllAsRead } from '@/actions/App/Http/Controllers/NotificationController';
import Heading from '@/components/heading';
import { DataTablePagination } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { NotificationIcon } from '@/components/lms/notification-icon';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/notifications';
import type { AppNotification, Paginated } from '@/types';

type Props = {
    inbox: Paginated<AppNotification>;
};

export default function NotificationsIndex({ inbox }: Props) {
    setLayoutProps({
        breadcrumbs: [{ title: 'Notifikasi', href: index() }],
    });

    const hasUnread = inbox.data.some((item) => !item.read_at);

    return (
        <>
            <Head title="Notifikasi" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Notifikasi"
                        description="Pengumuman, nilai, dan aktivitas dari kursus Anda."
                    />
                    {hasUnread && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.visit(markAllAsRead(), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            <CheckCheck />
                            Tandai semua telah dibaca
                        </Button>
                    )}
                </div>

                {inbox.data.length === 0 ? (
                    <EmptyState
                        icon={Bell}
                        title="Belum ada notifikasi"
                        description="Notifikasi seputar kursus Anda akan muncul di sini."
                        className="border"
                    />
                ) : (
                    <ul className="divide-y border">
                        {inbox.data.map((notification) => (
                            <li key={notification.id}>
                                <Link
                                    href={notification.url}
                                    className={cn(
                                        'flex items-start gap-3 p-4 transition-colors hover:bg-muted/50',
                                        !notification.read_at && 'bg-primary/5',
                                    )}
                                >
                                    <NotificationIcon
                                        kind={notification.kind}
                                    />
                                    <div className="grid min-w-0 flex-1 gap-1">
                                        <p
                                            className={cn(
                                                'text-sm',
                                                !notification.read_at &&
                                                    'font-semibold',
                                            )}
                                        >
                                            {notification.title}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {notification.message}
                                        </p>
                                        <time
                                            dateTime={notification.created_at}
                                            title={formatDateTime(
                                                notification.created_at,
                                            )}
                                            className="text-xs text-muted-foreground"
                                        >
                                            {formatRelativeTime(
                                                notification.created_at,
                                            )}
                                        </time>
                                    </div>
                                    {!notification.read_at && (
                                        <span
                                            className="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
                                            aria-label="Belum dibaca"
                                        />
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {inbox.last_page > 1 && (
                    <DataTablePagination paginator={inbox} />
                )}
            </div>
        </>
    );
}
