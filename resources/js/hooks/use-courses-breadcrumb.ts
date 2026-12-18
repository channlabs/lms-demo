import { usePage } from '@inertiajs/react';
import { index } from '@/routes/instructor/courses';
import type { BreadcrumbItem } from '@/types';

/**
 * Root breadcrumb of the course management pages: admins manage every course, instructors only their own.
 */
export function useCoursesBreadcrumb(): BreadcrumbItem {
    const { auth } = usePage().props;

    return {
        title: auth.user.role === 'admin' ? 'Semua Kursus' : 'Kursus Saya',
        href: index(),
    };
}
