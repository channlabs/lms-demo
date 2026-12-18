import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { Megaphone, Pencil, Pin, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactElement } from 'react';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Instructor/AnnouncementController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { CourseManageHeader } from '@/components/lms/course-manage-header';
import { DataTablePagination } from '@/components/lms/data-table';
import { EmptyState } from '@/components/lms/empty-state';
import { RichTextContent } from '@/components/lms/rich-text-content';
import { RichTextEditor } from '@/components/lms/rich-text-editor';
import { SwitchField } from '@/components/lms/switch-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit } from '@/routes/instructor/courses';
import { index as announcementsIndex } from '@/routes/instructor/courses/announcements';
import type { Announcement, Course, Paginated } from '@/types';

type Props = {
    course: Course;
    announcements: Paginated<Announcement>;
};

export default function CourseAnnouncements({ course, announcements }: Props) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: edit(course) },
            { title: 'Pengumuman', href: announcementsIndex(course) },
        ],
    });

    return (
        <>
            <Head title={`Pengumuman - ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <CourseManageHeader course={course} />

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-sm text-muted-foreground">
                        Pengumuman baru akan dikirimkan ke semua peserta kursus
                        melalui notifikasi dan email.
                    </p>
                    <AnnouncementDialog
                        course={course}
                        trigger={<Button />}
                        triggerLabel={
                            <>
                                <Plus />
                                Pengumuman baru
                            </>
                        }
                    />
                </div>

                {announcements.data.length === 0 ? (
                    <EmptyState
                        icon={Megaphone}
                        title="Belum ada pengumuman"
                        description="Gunakan pengumuman untuk membagikan informasi penting, jadwal, atau perubahan materi pelajaran."
                        className="border"
                    />
                ) : (
                    <div className="grid gap-4">
                        {announcements.data.map((announcement) => (
                            <article
                                key={announcement.id}
                                className="grid gap-3 border p-4"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div className="grid gap-1">
                                        <h2 className="flex flex-wrap items-center gap-2 font-semibold">
                                            {announcement.title}
                                            {announcement.is_pinned && (
                                                <Badge variant="secondary">
                                                    <Pin />
                                                    Pinned
                                                </Badge>
                                            )}
                                        </h2>
                                        <p className="text-xs text-muted-foreground">
                                            {announcement.author?.name} ·{' '}
                                            {formatDateTime(
                                                announcement.created_at,
                                            )}
                                        </p>
                                    </div>
                                    <div className="flex gap-1">
                                        <AnnouncementDialog
                                            course={course}
                                            announcement={announcement}
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`Edit ${announcement.title}`}
                                                />
                                            }
                                            triggerLabel={<Pencil />}
                                        />
                                        <ConfirmDialog
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`Delete ${announcement.title}`}
                                                />
                                            }
                                            triggerLabel={<Trash2 />}
                                            title="Delete announcement?"
                                            description="The announcement will no longer be visible to students."
                                            confirmLabel="Delete"
                                            onConfirm={(finish) =>
                                                router.visit(
                                                    destroy(announcement),
                                                    {
                                                        preserveScroll: true,
                                                        onFinish: finish,
                                                    },
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                                <RichTextContent html={announcement.body} />
                            </article>
                        ))}

                        {announcements.last_page > 1 && (
                            <DataTablePagination paginator={announcements} />
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

function AnnouncementDialog({
    course,
    announcement,
    trigger,
    triggerLabel,
}: {
    course: Course;
    announcement?: Announcement;
    trigger: ReactElement;
    triggerLabel: React.ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const action = announcement
        ? update.form(announcement)
        : store.form(course);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger render={trigger}>{triggerLabel}</DialogTrigger>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {announcement
                            ? 'Edit announcement'
                            : 'New announcement'}
                    </DialogTitle>
                    <DialogDescription>
                        {announcement
                            ? 'Changes do not resend notifications.'
                            : 'All students in the course will receive a notification.'}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                >
                    {({ errors, processing }) => (
                        <FieldGroup>
                            <Field
                                data-invalid={
                                    Boolean(errors.title) || undefined
                                }
                            >
                                <FieldLabel htmlFor="announcement-title">
                                    Title
                                </FieldLabel>
                                <Input
                                    id="announcement-title"
                                    name="title"
                                    defaultValue={announcement?.title}
                                    placeholder="e.g. Class schedule change"
                                    maxLength={150}
                                    required
                                    aria-invalid={
                                        Boolean(errors.title) || undefined
                                    }
                                />
                                <FieldError>{errors.title}</FieldError>
                            </Field>
                            <Field
                                data-invalid={Boolean(errors.body) || undefined}
                            >
                                <FieldLabel htmlFor="announcement-body">
                                    Body
                                </FieldLabel>
                                <RichTextEditor
                                    id="announcement-body"
                                    name="body"
                                    defaultValue={announcement?.body}
                                    placeholder="Write an announcement for students..."
                                    invalid={Boolean(errors.body)}
                                />
                                <FieldError>{errors.body}</FieldError>
                            </Field>
                            <SwitchField
                                id="announcement-pinned"
                                name="is_pinned"
                                label="Pin to top"
                                description="Pinned announcements always appear at the top."
                                defaultChecked={announcement?.is_pinned}
                            />
                            <DialogFooter>
                                <DialogClose
                                    render={<Button variant="outline" />}
                                >
                                    Cancel
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {announcement ? 'Save' : 'Publish'}
                                </Button>
                            </DialogFooter>
                        </FieldGroup>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
