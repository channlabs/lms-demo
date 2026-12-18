import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { destroy } from '@/actions/App/Http/Controllers/Instructor/CourseController';
import Heading from '@/components/heading';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import type { CourseFormOptions } from '@/components/lms/course-form';
import { CourseForm } from '@/components/lms/course-form';
import { CourseManageHeader } from '@/components/lms/course-manage-header';
import { Button } from '@/components/ui/button';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit } from '@/routes/instructor/courses';
import type { Course } from '@/types';

type Props = CourseFormOptions & {
    course: Course;
};

export default function CoursesEdit({ course, ...options }: Props) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: edit(course) },
        ],
    });

    return (
        <>
            <Head title={`Pengaturan - ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <CourseManageHeader course={course} />

                <CourseForm
                    key={course.updated_at}
                    course={course}
                    {...options}
                />

                <div className="grid gap-4 border border-destructive/30 p-4">
                    <Heading
                        variant="small"
                        title="Hapus kursus"
                        description="Kursus akan dipindahkan ke tempat sampah dan tidak akan muncul lagi di mana pun."
                    />
                    <div>
                        <ConfirmDialog
                            trigger={<Button variant="destructive" />}
                            triggerLabel={
                                <>
                                    <Trash2 />
                                    Hapus kursus
                                </>
                            }
                            title="Hapus kursus ini?"
                            description={`"${course.title}" beserta kurikulumnya tidak akan dapat diakses lagi.`}
                            confirmLabel="Hapus"
                            onConfirm={(finish) =>
                                router.visit(destroy(course), {
                                    onFinish: finish,
                                })
                            }
                        />
                    </div>
                </div>
            </div>
        </>
    );
}
