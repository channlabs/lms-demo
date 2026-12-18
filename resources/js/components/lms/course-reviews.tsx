import { Form, router } from '@inertiajs/react';
import { MessageSquareQuote, Trash2 } from 'lucide-react';
import {
    destroy as destroyReview,
    store as storeReview,
} from '@/actions/App/Http/Controllers/CourseReviewController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { EmptyState } from '@/components/lms/empty-state';
import { StarRating, StarRatingInput } from '@/components/lms/star-rating';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
} from '@/components/ui/field';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useInitials } from '@/hooks/use-initials';
import { formatDate } from '@/lib/format';
import type { CourseReview, ReviewEligibility } from '@/types';

type Props = {
    courseSlug: string;
    ratingAverage: number | null;
    reviewsCount: number;
    reviews?: CourseReview[];
    myReview: CourseReview | null;
    eligibility: ReviewEligibility | null;
};

export function CourseReviews({
    courseSlug,
    ratingAverage,
    reviewsCount,
    reviews,
    myReview,
    eligibility,
}: Props) {
    return (
        <div className="grid gap-6">
            <div className="flex items-center gap-4">
                <span className="text-4xl font-semibold tabular-nums">
                    {ratingAverage?.toLocaleString('en-US') ?? '-'}
                </span>
                <div className="grid gap-1">
                    <StarRating
                        value={ratingAverage ?? 0}
                        className="text-lg"
                    />
                    <span className="text-sm text-muted-foreground">
                        {reviewsCount} ulasan
                    </span>
                </div>
            </div>

            {eligibility &&
                (eligibility.allowed ? (
                    <ReviewForm courseSlug={courseSlug} myReview={myReview} />
                ) : (
                    <p className="border bg-muted/30 p-3 text-sm text-muted-foreground">
                        {eligibility.reason}
                    </p>
                ))}

            <ReviewList reviews={reviews} />
        </div>
    );
}

function ReviewForm({
    courseSlug,
    myReview,
}: {
    courseSlug: string;
    myReview: CourseReview | null;
}) {
    return (
        <Form
            {...storeReview.form(courseSlug)}
            options={{ preserveScroll: true }}
            className="border p-4"
        >
            {({ errors, processing }) => (
                <FieldSet>
                    <FieldLegend>
                        {myReview ? 'Ulasan Anda' : 'Tulis ulasan'}
                    </FieldLegend>
                    <FieldDescription>
                        Bagikan pengalaman Anda untuk membantu peserta lainnya.
                    </FieldDescription>
                    <FieldGroup>
                        <Field
                            data-invalid={Boolean(errors.rating) || undefined}
                        >
                            <FieldLabel>Penilaian</FieldLabel>
                            <StarRatingInput
                                name="rating"
                                defaultValue={myReview?.rating}
                                invalid={Boolean(errors.rating)}
                            />
                            <FieldError>{errors.rating}</FieldError>
                        </Field>
                        <Field data-invalid={Boolean(errors.body) || undefined}>
                            <FieldLabel htmlFor="review-body">
                                Ulasan (opsional)
                            </FieldLabel>
                            <Textarea
                                id="review-body"
                                name="body"
                                rows={3}
                                maxLength={2000}
                                defaultValue={myReview?.body ?? ''}
                                placeholder="Apa yang Anda sukai dari kursus ini?"
                                aria-invalid={Boolean(errors.body) || undefined}
                            />
                            <FieldError>{errors.body}</FieldError>
                        </Field>
                    </FieldGroup>
                    <Field orientation="horizontal" className="justify-end">
                        {myReview && (
                            <ConfirmDialog
                                trigger={
                                    <Button type="button" variant="ghost" />
                                }
                                triggerLabel={
                                    <>
                                        <Trash2 />
                                        Hapus
                                    </>
                                }
                                title="Hapus ulasan?"
                                description="Ulasan dan penilaian Anda akan dihapus dari kursus ini."
                                confirmLabel="Hapus"
                                onConfirm={(finish) =>
                                    router.visit(destroyReview(myReview.id), {
                                        preserveScroll: true,
                                        onFinish: finish,
                                    })
                                }
                            />
                        )}
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {myReview ? 'Perbarui ulasan' : 'Kirim ulasan'}
                        </Button>
                    </Field>
                </FieldSet>
            )}
        </Form>
    );
}

function ReviewList({ reviews }: { reviews?: CourseReview[] }) {
    const getInitials = useInitials();

    if (!reviews) {
        return (
            <div className="grid gap-4" aria-busy="true">
                {[0, 1].map((item) => (
                    <div key={item} className="flex gap-3">
                        <Skeleton className="size-8 rounded-full" />
                        <div className="grid flex-1 gap-2">
                            <Skeleton className="h-4 w-40" />
                            <Skeleton className="h-4 w-full" />
                        </div>
                    </div>
                ))}
            </div>
        );
    }

    if (reviews.length === 0) {
        return (
            <EmptyState
                icon={MessageSquareQuote}
                title="Belum ada ulasan"
                description="Ulasan dari peserta akan muncul di sini."
                className="border"
            />
        );
    }

    return (
        <ul className="divide-y border-y">
            {reviews.map((review) => (
                <li key={review.id} className="flex gap-3 py-4">
                    <Avatar className="size-8">
                        <AvatarImage
                            src={review.user?.avatar ?? undefined}
                            alt=""
                        />
                        <AvatarFallback className="text-xs">
                            {getInitials(review.user?.name ?? '')}
                        </AvatarFallback>
                    </Avatar>
                    <div className="grid min-w-0 flex-1 gap-1">
                        <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                            <span className="font-medium">
                                {review.user?.name}
                            </span>
                            <StarRating value={review.rating} />
                            <span className="text-xs text-muted-foreground">
                                {formatDate(review.updated_at)}
                            </span>
                        </div>
                        {review.body && (
                            <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                                {review.body}
                            </p>
                        )}
                    </div>
                </li>
            ))}
        </ul>
    );
}
