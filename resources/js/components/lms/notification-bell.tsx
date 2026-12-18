import { Link, router, usePage } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { markAllAsRead } from '@/actions/App/Http/Controllers/NotificationController';
import { NotificationIcon } from '@/components/lms/notification-icon';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as notificationsIndex } from '@/routes/notifications';

export function NotificationBell({ className }: { className?: string }) {
    const { notifications } = usePage().props;

    if (!notifications) {
        return null;
    }

    const { unread_count: unreadCount, recent } = notifications;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={
                    <Button
                        variant="ghost"
                        size="icon"
                        className={cn('relative', className)}
                        aria-label={
                            unreadCount > 0
                                ? `Notifikasi (${unreadCount} belum dibaca)`
                                : 'Notifikasi'
                        }
                    />
                }
            >
                <Bell />
                {unreadCount > 0 && (
                    <span className="absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-none font-semibold text-white tabular-nums">
                        {unreadCount > 9 ? '9+' : unreadCount}
                    </span>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="w-80 max-w-[calc(100vw-2rem)]"
            >
                <DropdownMenuGroup>
                    <DropdownMenuLabel className="flex items-center justify-between gap-2">
                        <span>Notifikasi</span>
                        {unreadCount > 0 && (
                            <Button
                                variant="ghost"
                                size="xs"
                                onClick={() =>
                                    router.visit(markAllAsRead(), {
                                        preserveScroll: true,
                                        preserveState: true,
                                    })
                                }
                            >
                                <CheckCheck />
                                Tandai dibaca
                            </Button>
                        )}
                    </DropdownMenuLabel>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                {recent.length === 0 ? (
                    <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                        Belum ada notifikasi.
                    </p>
                ) : (
                    <DropdownMenuGroup>
                        {recent.map((notification) => (
                            <DropdownMenuItem
                                key={notification.id}
                                className="items-start gap-3 py-2"
                                render={<Link href={notification.url} />}
                            >
                                <NotificationIcon
                                    kind={notification.kind}
                                    className="mt-0.5"
                                />
                                <div className="grid min-w-0 flex-1 gap-0.5">
                                    <span
                                        className={cn(
                                            'truncate text-sm',
                                            !notification.read_at &&
                                                'font-semibold',
                                        )}
                                    >
                                        {notification.title}
                                    </span>
                                    <span className="line-clamp-2 text-xs text-muted-foreground">
                                        {notification.message}
                                    </span>
                                    <span className="text-[11px] text-muted-foreground">
                                        {formatRelativeTime(
                                            notification.created_at,
                                        )}
                                    </span>
                                </div>
                                {!notification.read_at && (
                                    <span
                                        className="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
                                        aria-label="Belum dibaca"
                                    />
                                )}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuGroup>
                )}
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    className="justify-center text-sm"
                    render={<Link href={notificationsIndex()} />}
                >
                    Lihat semua notifikasi
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
