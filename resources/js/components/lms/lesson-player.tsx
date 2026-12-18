import { Download, FileText } from 'lucide-react';
import { RichTextContent } from '@/components/lms/rich-text-content';
import { Button } from '@/components/ui/button';
import { formatFileSize } from '@/lib/format';
import type { Lesson } from '@/types';

export function LessonPlayer({ lesson }: { lesson: Lesson }) {
    const attachments = lesson.attachments ?? [];

    return (
        <div className="grid gap-6">
            {lesson.type === 'video' && <LessonVideo lesson={lesson} />}

            {lesson.content && <RichTextContent html={lesson.content} />}

            {attachments.length > 0 && (
                <section className="grid gap-2">
                    <h2 className="text-sm font-semibold">
                        {lesson.type === 'file'
                            ? 'Lesson files'
                            : 'Attachments'}
                    </h2>
                    <ul className="divide-y border">
                        {attachments.map((attachment) => (
                            <li
                                key={attachment.id}
                                className="flex items-center gap-3 p-3"
                            >
                                <FileText className="size-5 shrink-0 text-muted-foreground" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">
                                        {attachment.name}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatFileSize(attachment.size)}
                                    </p>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    nativeButton={false}
                                    render={
                                        <a href={attachment.download_url} />
                                    }
                                >
                                    <Download />
                                    Download
                                </Button>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {!lesson.content &&
                attachments.length === 0 &&
                lesson.type !== 'video' &&
                lesson.type !== 'quiz' &&
                lesson.type !== 'assignment' && (
                    <p className="text-sm text-muted-foreground">
                        This lesson has no content yet.
                    </p>
                )}
        </div>
    );
}

function LessonVideo({ lesson }: { lesson: Lesson }) {
    if (lesson.video_provider === 'upload' && lesson.video_stream_url) {
        return (
            <video
                key={lesson.id}
                src={lesson.video_stream_url}
                controls
                controlsList="nodownload"
                preload="metadata"
                className="aspect-video w-full bg-black"
            />
        );
    }

    if (lesson.video_embed_url) {
        return (
            <div className="aspect-video w-full overflow-hidden bg-black">
                <iframe
                    key={lesson.id}
                    src={lesson.video_embed_url}
                    title={lesson.title}
                    className="size-full"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    allowFullScreen
                />
            </div>
        );
    }

    return (
        <div className="flex aspect-video w-full items-center justify-center bg-muted text-sm text-muted-foreground">
            Video is not available yet.
        </div>
    );
}
