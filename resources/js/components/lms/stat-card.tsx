import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

type StatCardProps = {
    title: string;
    value?: ReactNode;
    description?: ReactNode;
    icon?: LucideIcon;
};

/**
 * Renders a skeleton while `value` is undefined, so it can be fed deferred props directly.
 */
export function StatCard({
    title,
    value,
    description,
    icon: Icon,
}: StatCardProps) {
    return (
        <Card className="gap-2">
            <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle className="text-sm font-medium text-muted-foreground">
                    {title}
                </CardTitle>
                {Icon && <Icon className="size-4 text-muted-foreground" />}
            </CardHeader>
            <CardContent>
                {value === undefined ? (
                    <Skeleton className="h-8 w-20" />
                ) : (
                    <div className="text-2xl font-semibold tabular-nums">
                        {value}
                    </div>
                )}
                {description && (
                    <p className="mt-1 text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
