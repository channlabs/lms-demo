import { usePage } from '@inertiajs/react';
import {
    BookOpen,
    ClipboardCheck,
    Compass,
    LayoutGrid,
    Tags,
    Users,
} from 'lucide-react';
import { dashboard } from '@/routes';
import { index as categoriesIndex } from '@/routes/admin/categories';
import { index as catalogIndex } from '@/routes/catalog';
import { index as instructorCoursesIndex } from '@/routes/instructor/courses';
import { index as gradingIndex } from '@/routes/instructor/grading';
import { index as studentsIndex } from '@/routes/instructor/students';
import { index as studentCoursesIndex } from '@/routes/student/courses';
import type { NavItem, UserRole } from '@/types';

const dashboardNavItem: NavItem = {
    title: 'Dashboard',
    href: dashboard(),
    icon: LayoutGrid,
};

const catalogNavItem: NavItem = {
    title: 'Jelajahi Kursus',
    href: catalogIndex(),
    icon: Compass,
};

const instructorCoursesNavItem: NavItem = {
    title: 'Kursus Saya',
    href: instructorCoursesIndex(),
    icon: BookOpen,
};

const studentsNavItem: NavItem = {
    title: 'Peserta',
    href: studentsIndex(),
    icon: Users,
};

const gradingNavItem: NavItem = {
    title: 'Penilaian',
    href: gradingIndex(),
    icon: ClipboardCheck,
};

/**
 * Main menu per role. Each LMS phase appends its pages here.
 */
const mainNavItemsByRole: Record<UserRole, NavItem[]> = {
    admin: [
        dashboardNavItem,
        {
            title: 'Kategori',
            href: categoriesIndex(),
            icon: Tags,
        },
        { ...instructorCoursesNavItem, title: 'Semua Kursus' },
        studentsNavItem,
        gradingNavItem,
        catalogNavItem,
    ],
    instructor: [
        dashboardNavItem,
        instructorCoursesNavItem,
        studentsNavItem,
        gradingNavItem,
        catalogNavItem,
    ],
    student: [
        dashboardNavItem,
        {
            title: 'Kursus Saya',
            href: studentCoursesIndex(),
            icon: BookOpen,
        },
        catalogNavItem,
    ],
};

export function useMainNavItems(): NavItem[] {
    const { auth } = usePage().props;

    return mainNavItemsByRole[auth.user.role] ?? [dashboardNavItem];
}
