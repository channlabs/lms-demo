import { Link, router, usePage } from '@inertiajs/react';
import { Copy, Eye, EyeOff, RefreshCw, Send } from 'lucide-react';
import { toast } from 'sonner';
import { update as regenerateEnrollCode } from '@/actions/App/Http/Controllers/Instructor/CourseEnrollCodeController';
import {
    destroy as unpublish,
    store as publish,
} from '@/actions/App/Http/Controllers/Instructor/CoursePublicationController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { CourseStatusBadge } from '@/components/lms/course-status-badge';
import { Button } from '@/components/ui/button';
import { FieldError } from '@/components/ui/field';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { edit as courseEdit } from '@/routes/instructor/courses';
import { show as learnShow } from '@/routes/learn';
import { index as announcementsIndex } from '@/routes/instructor/courses/announcements';
import { edit as curriculumEdit } from '@/routes/instructor/courses/curriculum';
import { show as gradebookShow } from '@/routes/instructor/courses/gradebook';
import { index as studentsIndex } from '@/routes/instructor/courses/students';
import type { Course } from '@/types';

export function CourseManageHeader({ course }: { course: Course }) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const { isCurrentUrl } = useCurrentUrl();

    const tabs = [
        { title: 'Pengaturan', href: courseEdit(course) },
        { title: 'Kurikulum', href: curriculumEdit(course) },
        { title: 'Peserta', href: studentsIndex(course) },
        { title: 'Pengumuman', href: announcementsIndex(course) },
        { title: 'Nilai', href: gradebookShow(course) },
    ];

    const activeTab = tabs.find((tab) => isCurrentUrl(tab.href));

    function copyEnrollCode(): void {
        void navigator.clipboard.writeText(course.enroll_code);
        toast.success('Kode pendaftaran berhasil disalin.');
    }

    return (
        <div className="grid gap-4 border-b pb-4">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="grid gap-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="text-xl font-semibold tracking-tight">
                            {course.title}
                        </h1>
                        <CourseStatusBadge
                            status={course.status}
                            label={course.status_label}
                        />
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        <span>{course.visibility_label}</span>
                        <span aria-hidden>•</span>
                        <span>Kode pendaftaran:</span>
                        <code className="font-mono font-medium text-foreground">
                            {course.enroll_code}
                        </code>
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            aria-label="Salin kode pendaftaran"
                            onClick={copyEnrollCode}
                        >
                            <Copy />
                        </Button>
                        <ConfirmDialog
                            trigger={
                                <Button
                                    variant="ghost"
                                    size="icon-xs"
                                    aria-label="Buat kode pendaftaran baru"
                                />
                            }
                            triggerLabel={<RefreshCw />}
                            title="Buat kode pendaftaran baru?"
                            description="Kode lama tidak akan bisa digunakan lagi untuk mendaftar."
                            confirmLabel="Buat kode baru"
                            destructive={false}
                            onConfirm={(finish) =>
                                router.visit(regenerateEnrollCode(course), {
                                    preserveScroll: true,
                                    onFinish: finish,
                                })
                            }
                        />
                    </div>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        nativeButton={false}
                        render={<Link href={learnShow(course.slug)} />}
                    >
                        <Eye />
                        Pratinjau
                    </Button>
                    {course.status === 'published' ? (
                        <ConfirmDialog
                            trigger={<Button variant="outline" />}
                            triggerLabel={
                                <>
                                    <EyeOff />
                                    Kembalikan ke draf
                                </>
                            }
                            title="Kembalikan ke draf?"
                            description="Kursus tidak akan muncul di katalog sampai dipublikasikan kembali."
                            confirmLabel="Kembalikan ke draf"
                            destructive={false}
                            onConfirm={(finish) =>
                                router.visit(unpublish(course), {
                                    preserveScroll: true,
                                    onFinish: finish,
                                })
                            }
                        />
                    ) : (
                        <Button
                            onClick={() =>
                                router.visit(publish(course), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            <Send />
                            Publikasikan
                        </Button>
                    )}
                </div>
            </div>

            <FieldError>{errors.publication}</FieldError>

            <Tabs value={activeTab?.title ?? null}>
                <TabsList variant="line">
                    {tabs.map((tab) => (
                        <TabsTrigger
                            key={tab.title}
                            value={tab.title}
                            nativeButton={false}
                            render={<Link href={tab.href} prefetch />}
                        >
                            {tab.title}
                        </TabsTrigger>
                    ))}
                </TabsList>
            </Tabs>
        </div>
    );
}
