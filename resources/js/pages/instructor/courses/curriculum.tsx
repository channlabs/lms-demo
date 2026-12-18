import { Head, setLayoutProps } from '@inertiajs/react';
import { CourseManageHeader } from '@/components/lms/course-manage-header';
import { CurriculumEditor } from '@/components/lms/curriculum-editor';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit } from '@/routes/instructor/courses';
import { edit as curriculumEdit } from '@/routes/instructor/courses/curriculum';
import type { Course, Option } from '@/types';

type Props = {
    course: Course;
    lessonTypes: Option[];
};

/**
 * Remount the editor whenever the server-side structure changes (add, rename, delete).
 */
function curriculumSignature(course: Course): string {
    return JSON.stringify(
        (course.sections ?? []).map((section) => [
            section.id,
            section.title,
            section.description,
            (section.lessons ?? []).map((lesson) => [
                lesson.id,
                lesson.title,
                lesson.is_preview,
                lesson.attachments_count,
            ]),
        ]),
    );
}

export default function CourseCurriculum({ course, lessonTypes }: Props) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: edit(course) },
            { title: 'Kurikulum', href: curriculumEdit(course) },
        ],
    });

    return (
        <>
            <Head title={`Kurikulum - ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <CourseManageHeader course={course} />
                <CurriculumEditor
                    key={curriculumSignature(course)}
                    course={course}
                    lessonTypes={lessonTypes}
                />
            </div>
        </>
    );
}
