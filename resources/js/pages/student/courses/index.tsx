import { Head, Link } from '@inertiajs/react';
import { BookOpen, Compass } from 'lucide-react';
import Heading from '@/components/heading';
import { CourseCard } from '@/components/lms/course-card';
import { EmptyState } from '@/components/lms/empty-state';
import { EnrollByCodeDialog } from '@/components/lms/enroll-by-code-dialog';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { index as catalogIndex } from '@/routes/catalog';
import { show as learnShow } from '@/routes/learn';
import { index } from '@/routes/student/courses';
import type { Enrollment, EnrollmentStatus } from '@/types';

type Props = {
    enrollments: Enrollment[];
};

const tabs: { value: EnrollmentStatus; label: string; empty: string }[] = [
    {
        value: 'active',
        label: 'Sedang Dipelajari',
        empty: 'Anda belum terdaftar di kursus apa pun.',
    },
    {
        value: 'completed',
        label: 'Selesai',
        empty: 'Belum ada kursus yang selesai.',
    },
];

export default function StudentCoursesIndex({ enrollments }: Props) {
    return (
        <>
            <Head title="Kursus Saya" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Kursus Saya"
                        description="Kursus yang sedang Anda ikuti dan telah Anda selesaikan."
                    />
                    <div className="flex flex-wrap gap-2">
                        <EnrollByCodeDialog />
                        <Button
                            nativeButton={false}
                            render={<Link href={catalogIndex()} />}
                        >
                            <Compass />
                            Jelajahi kursus
                        </Button>
                    </div>
                </div>

                <Tabs defaultValue="active">
                    <TabsList>
                        {tabs.map((tab) => (
                            <TabsTrigger key={tab.value} value={tab.value}>
                                {tab.label} (
                                {
                                    enrollments.filter(
                                        (e) => e.status === tab.value,
                                    ).length
                                }
                                )
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    {tabs.map((tab) => {
                        const items = enrollments.filter(
                            (enrollment) => enrollment.status === tab.value,
                        );

                        return (
                            <TabsContent
                                key={tab.value}
                                value={tab.value}
                                className="pt-4"
                            >
                                {items.length === 0 ? (
                                    <EmptyState
                                        icon={BookOpen}
                                        title={tab.empty}
                                        description="Temukan kursus baru di katalog atau gabung dengan kode dari instruktur Anda."
                                        className="border"
                                    />
                                ) : (
                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                        {items.map(
                                            (enrollment) =>
                                                enrollment.course && (
                                                    <CourseCard
                                                        key={enrollment.id}
                                                        course={
                                                            enrollment.course
                                                        }
                                                        progress={
                                                            enrollment.progress_percent
                                                        }
                                                        footer={
                                                            <Button
                                                                size="sm"
                                                                variant={
                                                                    enrollment.status ===
                                                                    'completed'
                                                                        ? 'outline'
                                                                        : 'default'
                                                                }
                                                                nativeButton={
                                                                    false
                                                                }
                                                                render={
                                                                    <Link
                                                                        href={learnShow(
                                                                            enrollment
                                                                                .course
                                                                                .slug,
                                                                        )}
                                                                    />
                                                                }
                                                            >
                                                                {enrollment.status ===
                                                                'completed'
                                                                    ? 'Buka kembali'
                                                                    : enrollment.progress_percent >
                                                                        0
                                                                      ? 'Lanjutkan belajar'
                                                                      : 'Mulai belajar'}
                                                            </Button>
                                                        }
                                                    />
                                                ),
                                        )}
                                    </div>
                                )}
                            </TabsContent>
                        );
                    })}
                </Tabs>
            </div>
        </>
    );
}

StudentCoursesIndex.layout = {
    breadcrumbs: [{ title: 'Kursus Saya', href: index() }],
};
