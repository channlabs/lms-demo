import { Head, Link, usePage } from '@inertiajs/react';
import { ClipboardCheck, Compass, Plus } from 'lucide-react';
import { StudentOverview } from '@/components/dashboard/student-overview';
import { TeachingOverview } from '@/components/dashboard/teaching-overview';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as catalogIndex } from '@/routes/catalog';
import { create as createCourse } from '@/routes/instructor/courses';
import { index as gradingIndex } from '@/routes/instructor/grading';
import type { StudentDashboard, TeachingDashboard } from '@/types';

type Props =
    | { view: 'student'; student: StudentDashboard }
    | {
          view: 'teaching';
          scope: 'platform' | 'own';
          teaching: TeachingDashboard;
      };

export default function Dashboard(props: Props) {
    const { auth } = usePage().props;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={`Selamat datang kembali, ${firstName}`}
                        description={
                            props.view === 'student'
                                ? 'Berikut perkembangan pembelajaran Anda.'
                                : props.scope === 'platform'
                                  ? 'Ringkasan semua kursus di platform.'
                                  : 'Ringkasan kursus yang Anda ajar.'
                        }
                    />
                    <div className="flex flex-wrap gap-2">
                        {props.view === 'student' ? (
                            <Button
                                nativeButton={false}
                                render={<Link href={catalogIndex()} />}
                            >
                                <Compass />
                                Jelajahi kursus
                            </Button>
                        ) : (
                            <>
                                <Button
                                    variant="outline"
                                    nativeButton={false}
                                    render={<Link href={gradingIndex()} />}
                                >
                                    <ClipboardCheck />
                                    Penilaian
                                </Button>
                                <Button
                                    nativeButton={false}
                                    render={<Link href={createCourse()} />}
                                >
                                    <Plus />
                                    Kursus baru
                                </Button>
                            </>
                        )}
                    </div>
                </div>

                {props.view === 'student' ? (
                    <StudentOverview data={props.student} />
                ) : (
                    <TeachingOverview data={props.teaching} />
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
