import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, Download, Paperclip, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import {
    destroy as destroyAttachment,
    store as storeAttachment,
} from '@/actions/App/Http/Controllers/Instructor/LessonAttachmentController';
import {
    destroy,
    update,
} from '@/actions/App/Http/Controllers/Instructor/LessonController';
import { AssignmentEditor } from '@/components/lms/assignment-editor';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { LessonTypeIcon } from '@/components/lms/lesson-type-icon';
import { OptionSelect } from '@/components/lms/option-select';
import { QuizEditor } from '@/components/lms/quiz-editor';
import { RichTextEditor } from '@/components/lms/rich-text-editor';
import { SwitchField } from '@/components/lms/switch-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { formatFileSize } from '@/lib/format';
import { useCoursesBreadcrumb } from '@/hooks/use-courses-breadcrumb';
import { edit as courseEdit } from '@/routes/instructor/courses';
import { edit as curriculumEdit } from '@/routes/instructor/courses/curriculum';
import { edit } from '@/routes/instructor/lessons';
import type {
    Assignment,
    Lesson,
    Option,
    QuestionType,
    Quiz,
    SubmissionType,
    VideoProvider,
} from '@/types';

type Props = {
    lesson: Lesson;
    course: { id: number; title: string };
    section: { id: number; title: string };
    videoProviders: Option<VideoProvider>[];
    quiz: Quiz | null;
    questionTypes: Option<QuestionType>[];
    assignment: Assignment | null;
    submissionTypes: Option<SubmissionType>[];
};

export default function LessonEdit({
    lesson,
    course,
    section,
    videoProviders,
    quiz,
    questionTypes,
    assignment,
    submissionTypes,
}: Props) {
    const coursesBreadcrumb = useCoursesBreadcrumb();

    setLayoutProps({
        breadcrumbs: [
            coursesBreadcrumb,
            { title: course.title, href: courseEdit(course) },
            { title: 'Curriculum', href: curriculumEdit(course) },
            { title: lesson.title, href: edit(lesson) },
        ],
    });

    return (
        <>
            <Head title={`Lesson - ${lesson.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4 border-b pb-4">
                    <div className="grid gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            className="w-fit"
                            nativeButton={false}
                            render={<Link href={curriculumEdit(course)} />}
                        >
                            <ArrowLeft />
                            Back to curriculum
                        </Button>
                        <div className="flex items-center gap-2">
                            <LessonTypeIcon
                                type={lesson.type}
                                className="size-5 text-muted-foreground"
                            />
                            <h1 className="text-xl font-semibold tracking-tight">
                                {lesson.title}
                            </h1>
                            <Badge variant="outline">{lesson.type_label}</Badge>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Section: {section.title}
                        </p>
                    </div>
                    <ConfirmDialog
                        trigger={<Button variant="outline" />}
                        triggerLabel={
                            <>
                                <Trash2 />
                                Delete lesson
                            </>
                        }
                        title="Delete lesson?"
                        description={`"${lesson.title}" and its attachments will be permanently deleted.`}
                        confirmLabel="Delete"
                        onConfirm={(finish) =>
                            router.visit(destroy(lesson), { onFinish: finish })
                        }
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="lg:col-span-2">
                        <LessonForm
                            key={JSON.stringify(lesson)}
                            lesson={lesson}
                            videoProviders={videoProviders}
                        />
                    </div>
                    <AttachmentsCard lesson={lesson} />
                </div>

                {quiz && (
                    <QuizEditor quiz={quiz} questionTypes={questionTypes} />
                )}

                {assignment && (
                    <AssignmentEditor
                        assignment={assignment}
                        submissionTypes={submissionTypes}
                    />
                )}
            </div>
        </>
    );
}

function LessonForm({
    lesson,
    videoProviders,
}: {
    lesson: Lesson;
    videoProviders: Option<VideoProvider>[];
}) {
    const [provider, setProvider] = useState<string | null>(
        lesson.video_provider ?? 'youtube',
    );

    return (
        <Form {...update.form(lesson)} options={{ preserveScroll: true }}>
            {({ errors, processing, progress }) => (
                <FieldGroup>
                    <Field data-invalid={Boolean(errors.title) || undefined}>
                        <FieldLabel htmlFor="title">Lesson title</FieldLabel>
                        <Input
                            id="title"
                            name="title"
                            defaultValue={lesson.title}
                            placeholder="e.g. Introduction to HTML"
                            required
                            maxLength={150}
                            aria-invalid={Boolean(errors.title) || undefined}
                        />
                        <FieldError>{errors.title}</FieldError>
                    </Field>

                    {lesson.type === 'video' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Video</CardTitle>
                                <CardDescription>
                                    Use YouTube/Vimeo (recommended) or upload an
                                    MP4/WebM file up to 500 MB.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <FieldGroup>
                                    <Field
                                        data-invalid={
                                            Boolean(errors.video_provider) ||
                                            undefined
                                        }
                                    >
                                        <FieldLabel htmlFor="video_provider">
                                            Source
                                        </FieldLabel>
                                        <OptionSelect
                                            id="video_provider"
                                            name="video_provider"
                                            options={videoProviders}
                                            value={provider}
                                            onValueChange={setProvider}
                                            placeholder="Select a source"
                                        />
                                        <FieldError>
                                            {errors.video_provider}
                                        </FieldError>
                                    </Field>

                                    {provider === 'upload' ? (
                                        <Field
                                            data-invalid={
                                                Boolean(errors.video_file) ||
                                                undefined
                                            }
                                        >
                                            <FieldLabel htmlFor="video_file">
                                                Video file
                                            </FieldLabel>
                                            <Input
                                                id="video_file"
                                                name="video_file"
                                                type="file"
                                                accept="video/mp4,video/webm"
                                                aria-invalid={
                                                    Boolean(
                                                        errors.video_file,
                                                    ) || undefined
                                                }
                                            />
                                            {lesson.has_video_file && (
                                                <FieldDescription>
                                                    A video has already been
                                                    uploaded. Choose a new file
                                                    to replace it.
                                                </FieldDescription>
                                            )}
                                            {progress && (
                                                <Progress
                                                    value={
                                                        progress.percentage ?? 0
                                                    }
                                                />
                                            )}
                                            <FieldError>
                                                {errors.video_file}
                                            </FieldError>
                                        </Field>
                                    ) : (
                                        <Field
                                            data-invalid={
                                                Boolean(errors.video_url) ||
                                                undefined
                                            }
                                        >
                                            <FieldLabel htmlFor="video_url">
                                                Video URL
                                            </FieldLabel>
                                            <Input
                                                id="video_url"
                                                name="video_url"
                                                type="url"
                                                defaultValue={
                                                    lesson.video_url ?? ''
                                                }
                                                placeholder={
                                                    provider === 'vimeo'
                                                        ? 'https://vimeo.com/123456789'
                                                        : 'https://www.youtube.com/watch?v=...'
                                                }
                                                aria-invalid={
                                                    Boolean(errors.video_url) ||
                                                    undefined
                                                }
                                            />
                                            <FieldError>
                                                {errors.video_url}
                                            </FieldError>
                                        </Field>
                                    )}

                                    {lesson.video_embed_url &&
                                        provider !== 'upload' && (
                                            <div className="aspect-video overflow-hidden border bg-muted">
                                                <iframe
                                                    src={lesson.video_embed_url}
                                                    title={lesson.title}
                                                    className="size-full"
                                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                                    allowFullScreen
                                                />
                                            </div>
                                        )}
                                </FieldGroup>
                            </CardContent>
                        </Card>
                    )}

                    <Field data-invalid={Boolean(errors.content) || undefined}>
                        <FieldLabel htmlFor="content">
                            {lesson.type === 'text'
                                ? 'Lesson content'
                                : 'Notes / introduction (optional)'}
                        </FieldLabel>
                        <RichTextEditor
                            id="content"
                            name="content"
                            defaultValue={lesson.content}
                            invalid={Boolean(errors.content)}
                        />
                        <FieldError>{errors.content}</FieldError>
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            data-invalid={
                                Boolean(errors.duration_minutes) || undefined
                            }
                        >
                            <FieldLabel htmlFor="duration_minutes">
                                Estimated duration (minutes)
                            </FieldLabel>
                            <Input
                                id="duration_minutes"
                                name="duration_minutes"
                                type="number"
                                min={1}
                                defaultValue={lesson.duration_minutes ?? ''}
                                placeholder="e.g. 15"
                                aria-invalid={
                                    Boolean(errors.duration_minutes) ||
                                    undefined
                                }
                            />
                            <FieldError>{errors.duration_minutes}</FieldError>
                        </Field>
                        <SwitchField
                            id="is_preview"
                            name="is_preview"
                            label="Preview lesson"
                            description="Prospective students can view it without enrolling."
                            defaultChecked={lesson.is_preview}
                        />
                    </div>

                    <Field orientation="horizontal">
                        <Button type="submit" disabled={processing}>
                            Save lesson
                        </Button>
                    </Field>
                </FieldGroup>
            )}
        </Form>
    );
}

function AttachmentsCard({ lesson }: { lesson: Lesson }) {
    const attachments = lesson.attachments ?? [];

    return (
        <Card className="h-fit">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Paperclip className="size-4" />
                    Attachments
                </CardTitle>
                <CardDescription>
                    PDF, Office documents, ZIP, or images. Max. 20 MB per file.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                {attachments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No attachments yet.
                    </p>
                ) : (
                    <ul className="divide-y border">
                        {attachments.map((attachment) => (
                            <li
                                key={attachment.id}
                                className="flex items-center gap-2 p-2"
                            >
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm">
                                        {attachment.name}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatFileSize(attachment.size)}
                                    </p>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label={`Download ${attachment.name}`}
                                    nativeButton={false}
                                    render={
                                        <a href={attachment.download_url} />
                                    }
                                >
                                    <Download />
                                </Button>
                                <ConfirmDialog
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label={`Delete ${attachment.name}`}
                                        />
                                    }
                                    triggerLabel={<Trash2 />}
                                    title="Delete attachment?"
                                    description={`"${attachment.name}" will be permanently deleted.`}
                                    confirmLabel="Delete"
                                    onConfirm={(finish) =>
                                        router.visit(
                                            destroyAttachment(attachment),
                                            {
                                                preserveScroll: true,
                                                onFinish: finish,
                                            },
                                        )
                                    }
                                />
                            </li>
                        ))}
                    </ul>
                )}

                <Form
                    {...storeAttachment.form(lesson)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                >
                    {({ errors, processing, progress }) => (
                        <FieldGroup>
                            <Field
                                data-invalid={Boolean(errors.file) || undefined}
                            >
                                <FieldLabel
                                    htmlFor="attachment-file"
                                    className="sr-only"
                                >
                                    Attachment file
                                </FieldLabel>
                                <Input
                                    id="attachment-file"
                                    name="file"
                                    type="file"
                                    required
                                    aria-invalid={
                                        Boolean(errors.file) || undefined
                                    }
                                />
                                {progress && (
                                    <Progress
                                        value={progress.percentage ?? 0}
                                    />
                                )}
                                <FieldError>{errors.file}</FieldError>
                            </Field>
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={processing}
                            >
                                <Upload />
                                Upload attachment
                            </Button>
                        </FieldGroup>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}
