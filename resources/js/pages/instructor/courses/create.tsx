import { Head, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/heading';
import type { CourseFormOptions } from '@/components/lms/course-form';
import { CourseForm } from '@/components/lms/course-form';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { create } from '@/routes/instructor/courses';

export default function CoursesCreate(props: CourseFormOptions) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: 'Buat Kursus', href: create() },
        ],
    });

    return (
        <>
            <Head title="Buat Kursus" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Buat Kursus"
                    description="Kursus disimpan sebagai draf. Anda dapat mempublikasikannya setelah kurikulum siap."
                />
                <CourseForm {...props} />
            </div>
        </>
    );
}
