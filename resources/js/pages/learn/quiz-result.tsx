import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, RotateCcw, XCircle } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { cn } from '@/lib/utils';
import { lesson as learnLesson } from '@/routes/learn';
import { store as startAttempt } from '@/routes/quiz-attempts';
import type { QuizAttempt, ReviewQuestion } from '@/types';

type Props = {
    attempt: QuizAttempt;
    course: { title: string; slug: string };
    lesson: { id: number; title: string };
    quiz: {
        id: number;
        passing_score: number;
        show_answers: boolean;
        remaining_attempts: number | null;
    };
    canRetry: boolean;
    review: ReviewQuestion[];
};

export default function QuizResult({
    attempt,
    course,
    lesson,
    quiz,
    canRetry,
    review,
}: Props) {
    const percentage = attempt.percentage ?? 0;

    return (
        <>
            <Head title={`Hasil kuis - ${lesson.title}`} />

            <div className="min-h-svh bg-background">
                <main className="mx-auto grid w-full max-w-3xl gap-6 p-4 md:p-8">
                    <Button
                        variant="ghost"
                        size="sm"
                        className="w-fit"
                        nativeButton={false}
                        render={
                            <Link
                                href={learnLesson({
                                    course: course.slug,
                                    lesson: lesson.id,
                                })}
                            />
                        }
                    >
                        <ArrowLeft />
                        Kembali ke pelajaran
                    </Button>

                    <section className="grid gap-4 border p-6 text-center">
                        <p className="text-sm text-muted-foreground">
                            {lesson.title} · Percobaan #{attempt.attempt_number}
                        </p>
                        <p className="text-5xl font-semibold tabular-nums">
                            {percentage}%
                        </p>
                        <div className="flex justify-center">
                            {attempt.is_passed ? (
                                <Badge>
                                    <CheckCircle2 />
                                    Lulus
                                </Badge>
                            ) : (
                                <Badge variant="secondary">
                                    <XCircle />
                                    Belum lulus (nilai kelulusan{' '}
                                    {quiz.passing_score}%)
                                </Badge>
                            )}
                        </div>
                        <Progress value={percentage} />
                        <p className="text-sm text-muted-foreground">
                            Nilai {attempt.score} dari {attempt.max_score} poin
                            {attempt.status === 'expired' &&
                                ' · waktu habis, jawaban tersimpan tetap dinilai'}
                        </p>
                        {canRetry && (
                            <Form
                                {...startAttempt.form(quiz.id)}
                                className="flex justify-center"
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <RotateCcw />
                                        Coba lagi
                                        {quiz.remaining_attempts !== null &&
                                            ` (sisa ${quiz.remaining_attempts})`}
                                    </Button>
                                )}
                            </Form>
                        )}
                    </section>

                    <section className="grid gap-3">
                        <h2 className="font-semibold">Ringkasan jawaban</h2>
                        {!quiz.show_answers && (
                            <p className="text-sm text-muted-foreground">
                                Instruktur menyembunyikan kunci jawaban untuk
                                kuis ini.
                            </p>
                        )}
                        <ol className="grid gap-3">
                            {review.map((question, index) => (
                                <li
                                    key={question.id}
                                    className={cn(
                                        'grid gap-3 border border-l-4 p-4',
                                        question.is_correct
                                            ? 'border-l-primary'
                                            : 'border-l-destructive',
                                    )}
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <p className="text-sm whitespace-pre-line">
                                            <span className="font-semibold">
                                                {index + 1}.{' '}
                                            </span>
                                            {question.body}
                                        </p>
                                        <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                            {question.points_awarded}/
                                            {question.points}
                                        </span>
                                    </div>

                                    {question.type === 'short_answer' ? (
                                        <div className="grid gap-1 text-sm">
                                            <p>
                                                Jawaban Anda:{' '}
                                                <span className="font-medium">
                                                    {question.text_answer ||
                                                        '—'}
                                                </span>
                                            </p>
                                            {quiz.show_answers && (
                                                <p className="text-muted-foreground">
                                                    Jawaban yang diterima:{' '}
                                                    {question.options
                                                        .map((o) => o.body)
                                                        .join(', ')}
                                                </p>
                                            )}
                                        </div>
                                    ) : (
                                        <ul className="grid gap-1 text-sm">
                                            {question.options.map((option) => {
                                                const selected =
                                                    question.selected_option_ids.includes(
                                                        option.id,
                                                    );

                                                return (
                                                    <li
                                                        key={option.id}
                                                        className={cn(
                                                            'flex items-center gap-2 px-2 py-1',
                                                            selected &&
                                                                'bg-muted',
                                                            option.is_correct &&
                                                                'font-medium',
                                                        )}
                                                    >
                                                        {option.is_correct ? (
                                                            <CheckCircle2 className="size-4 text-primary" />
                                                        ) : selected &&
                                                          option.is_correct ===
                                                              false ? (
                                                            <XCircle className="size-4 text-destructive" />
                                                        ) : selected ? (
                                                            <span className="flex size-4 items-center justify-center">
                                                                <span className="size-2 rounded-full bg-foreground" />
                                                            </span>
                                                        ) : (
                                                            <span className="size-4" />
                                                        )}
                                                        {option.body}
                                                        {selected && (
                                                            <span className="text-xs text-muted-foreground">
                                                                (jawaban Anda)
                                                            </span>
                                                        )}
                                                    </li>
                                                );
                                            })}
                                        </ul>
                                    )}

                                    {question.explanation && (
                                        <p className="border-t pt-2 text-sm text-muted-foreground">
                                            <span className="font-medium text-foreground">
                                                Penjelasan:{' '}
                                            </span>
                                            {question.explanation}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    </section>
                </main>
            </div>
        </>
    );
}
