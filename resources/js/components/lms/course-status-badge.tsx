import { Badge } from '@/components/ui/badge';
import type { CourseStatus } from '@/types';

const variants: Record<CourseStatus, 'default' | 'secondary' | 'outline'> = {
    published: 'default',
    draft: 'secondary',
    archived: 'outline',
};

export function CourseStatusBadge({
    status,
    label,
}: {
    status: CourseStatus;
    label: string;
}) {
    return <Badge variant={variants[status]}>{label}</Badge>;
}
