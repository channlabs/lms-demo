import { Deferred, Form, InfiniteScroll, router } from '@inertiajs/react';
import type { VisitOptions } from '@inertiajs/core';
import { MessageSquare, Pin, PinOff, Reply, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    destroy as destroyComment,
    store as storeComment,
} from '@/actions/App/Http/Controllers/CommentController';
import {
    destroy as unpinComment,
    store as pinComment,
} from '@/actions/App/Http/Controllers/CommentPinController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { EmptyState } from '@/components/lms/empty-state';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useInitials } from '@/hooks/use-initials';
import { formatDateTime, formatRelativeTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DiscussionComment } from '@/types';

type DiscussionPage = { data: DiscussionComment[] };

/**
 * Every change re-fetches the first page of the thread list instead of merging into it.
 */
const refreshDiscussion: Pick<
    VisitOptions,
    'only' | 'reset' | 'preserveScroll'
> = {
    only: ['discussion', 'commentsCount'],
    reset: ['discussion'],
    preserveScroll: true,
};

export function LessonDiscussion({
    lessonId,
    discussion,
    canComment,
}: {
    lessonId: number;
    discussion?: DiscussionPage;
    canComment: boolean;
}) {
    return (
        <div className="grid gap-6">
            {canComment ? (
                <CommentForm
                    lessonId={lessonId}
                    placeholder="Tulis pertanyaan atau tanggapan Anda..."
                />
            ) : (
                <p className="text-sm text-muted-foreground">
                    Hanya peserta terdaftar yang dapat bergabung dalam diskusi.
                </p>
            )}

            <Deferred data="discussion" fallback={<DiscussionSkeleton />}>
                {discussion && discussion.data.length > 0 ? (
                    <InfiniteScroll
                        data="discussion"
                        manual
                        preserveUrl
                        className="grid gap-4"
                        next={({ loading, fetch, hasMore }) =>
                            hasMore && (
                                <Button
                                    variant="outline"
                                    className="w-full"
                                    disabled={loading}
                                    onClick={fetch}
                                >
                                    {loading && <Spinner />}
                                    Muat diskusi lainnya
                                </Button>
                            )
                        }
                    >
                        {discussion.data.map((comment) => (
                            <CommentThread
                                key={comment.id}
                                lessonId={lessonId}
                                comment={comment}
                                canComment={canComment}
                            />
                        ))}
                    </InfiniteScroll>
                ) : (
                    <EmptyState
                        icon={MessageSquare}
                        title="Belum ada diskusi"
                        description="Jadilah yang pertama bertanya tentang pelajaran ini."
                        className="border"
                    />
                )}
            </Deferred>
        </div>
    );
}

function CommentThread({
    lessonId,
    comment,
    canComment,
}: {
    lessonId: number;
    comment: DiscussionComment;
    canComment: boolean;
}) {
    const [replying, setReplying] = useState(false);

    return (
        <article
            className={cn(
                'grid gap-3 border p-4',
                comment.is_pinned && 'border-primary/40 bg-primary/5',
            )}
        >
            <CommentBody
                comment={comment}
                actions={
                    canComment &&
                    !comment.is_deleted && (
                        <Button
                            variant="ghost"
                            size="xs"
                            onClick={() => setReplying((value) => !value)}
                        >
                            <Reply />
                            Reply
                        </Button>
                    )
                }
            />

            {((comment.replies?.length ?? 0) > 0 || replying) && (
                <div className="grid gap-3 border-l-2 pl-4 sm:ml-11">
                    {comment.replies?.map((reply) => (
                        <CommentBody key={reply.id} comment={reply} />
                    ))}
                    {replying && (
                        <CommentForm
                            lessonId={lessonId}
                            parentId={comment.id}
                            placeholder={`Reply to ${comment.author?.name ?? 'comment'}...`}
                            autoFocus
                            onDone={() => setReplying(false)}
                        />
                    )}
                </div>
            )}
        </article>
    );
}

function CommentBody({
    comment,
    actions,
}: {
    comment: DiscussionComment;
    actions?: React.ReactNode;
}) {
    const getInitials = useInitials();

    if (comment.is_deleted) {
        return (
            <p className="text-sm text-muted-foreground italic">
                This comment has been deleted.
            </p>
        );
    }

    function togglePin(): void {
        router
            .optimistic<{ discussion?: DiscussionPage }>((props) => ({
                discussion: props.discussion && {
                    ...props.discussion,
                    data: props.discussion.data.map((item) =>
                        item.id === comment.id
                            ? { ...item, is_pinned: !comment.is_pinned }
                            : item,
                    ),
                },
            }))
            .visit(
                comment.is_pinned
                    ? unpinComment(comment.id)
                    : pinComment(comment.id),
                refreshDiscussion,
            );
    }

    return (
        <div className="flex gap-3">
            <Avatar className="size-8">
                <AvatarImage src={comment.author?.avatar ?? undefined} alt="" />
                <AvatarFallback className="text-xs">
                    {getInitials(comment.author?.name ?? '')}
                </AvatarFallback>
            </Avatar>
            <div className="grid min-w-0 flex-1 gap-1">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                    <span className="font-medium">{comment.author?.name}</span>
                    {comment.author?.is_instructor && (
                        <Badge variant="secondary">Instructor</Badge>
                    )}
                    {comment.is_pinned && (
                        <Badge variant="outline">
                            <Pin />
                            Pinned
                        </Badge>
                    )}
                    <time
                        dateTime={comment.created_at}
                        title={formatDateTime(comment.created_at)}
                        className="text-xs text-muted-foreground"
                    >
                        {formatRelativeTime(comment.created_at)}
                    </time>
                </div>
                <p className="text-sm break-words whitespace-pre-line">
                    {comment.body}
                </p>
                <div className="-ml-2 flex flex-wrap items-center gap-1">
                    {actions}
                    {comment.can_pin && (
                        <Button variant="ghost" size="xs" onClick={togglePin}>
                            {comment.is_pinned ? <PinOff /> : <Pin />}
                            {comment.is_pinned ? 'Unpin' : 'Pin'}
                        </Button>
                    )}
                    {comment.can_delete && (
                        <ConfirmDialog
                            trigger={<Button variant="ghost" size="xs" />}
                            triggerLabel={
                                <>
                                    <Trash2 />
                                    Delete
                                </>
                            }
                            title="Delete comment?"
                            description="Deleted comments cannot be restored."
                            confirmLabel="Delete"
                            onConfirm={(finish) =>
                                router.visit(destroyComment(comment.id), {
                                    ...refreshDiscussion,
                                    onFinish: finish,
                                })
                            }
                        />
                    )}
                </div>
            </div>
        </div>
    );
}

function CommentForm({
    lessonId,
    parentId,
    placeholder,
    autoFocus = false,
    onDone,
}: {
    lessonId: number;
    parentId?: number;
    placeholder: string;
    autoFocus?: boolean;
    onDone?: () => void;
}) {
    return (
        <Form
            {...storeComment.form(lessonId)}
            options={refreshDiscussion}
            resetOnSuccess
            onSuccess={onDone}
        >
            {({ errors, processing }) => {
                const error = errors.body ?? errors.parent_id;
                const fieldId = parentId
                    ? `reply-body-${parentId}`
                    : `comment-body-${lessonId}`;

                return (
                    <FieldGroup className="gap-2">
                        {parentId && (
                            <input
                                type="hidden"
                                name="parent_id"
                                value={parentId}
                            />
                        )}
                        <Field data-invalid={Boolean(error) || undefined}>
                            <FieldLabel htmlFor={fieldId} className="sr-only">
                                {parentId ? 'Reply' : 'Comment'}
                            </FieldLabel>
                            <Textarea
                                id={fieldId}
                                name="body"
                                rows={parentId ? 2 : 3}
                                maxLength={2000}
                                placeholder={placeholder}
                                autoFocus={autoFocus}
                                required
                                aria-invalid={Boolean(error) || undefined}
                            />
                            <FieldError>{error}</FieldError>
                        </Field>
                        <Field orientation="horizontal" className="justify-end">
                            {onDone && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={onDone}
                                >
                                    Cancel
                                </Button>
                            )}
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {parentId ? 'Send reply' : 'Send'}
                            </Button>
                        </Field>
                    </FieldGroup>
                );
            }}
        </Form>
    );
}

function DiscussionSkeleton() {
    return (
        <div
            className="grid gap-4"
            aria-busy="true"
            aria-label="Loading discussion"
        >
            {[0, 1, 2].map((item) => (
                <div key={item} className="flex gap-3 border p-4">
                    <Skeleton className="size-8 rounded-full" />
                    <div className="grid flex-1 gap-2">
                        <Skeleton className="h-4 w-40" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-4 w-2/3" />
                    </div>
                </div>
            ))}
        </div>
    );
}
