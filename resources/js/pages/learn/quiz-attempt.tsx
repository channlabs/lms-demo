import { Head, router, useHttp } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Clock, Send } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
    FieldTitle,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { cn } from '@/lib/utils';
import { update as saveAnswer } from '@/routes/quiz-attempts/answers';
import { submit as submitAttempt } from '@/routes/quiz-attempts';
import type { AttemptAnswer, AttemptQuestion, QuizAttempt } from '@/types';

type Props = {
    attempt: QuizAttempt;
    course: { title: string; slug: string };
    lesson: { id: number; title: string };
    quiz: { instructions: string | null; time_limit_minutes: number | null };
    serverNow: string;
    questions: AttemptQuestion[];
    answers: Record<string, AttemptAnswer>;
};

type SaveState = 'idle' | 'saving' | 'saved' | 'error';

const emptyAnswer: AttemptAnswer = {
    selected_option_ids: [],
    text_answer: null,
};

function formatRemaining(milliseconds: number): string {
    const totalSeconds = Math.max(0, Math.floor(milliseconds / 1000));
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
}

export default function QuizAttemptPage({
    attempt,
    lesson,
    questions,
    answers: initialAnswers,
    serverNow,
}: Props) {
    const [answers, setAnswers] = useState<Record<number, AttemptAnswer>>(() =>
        Object.fromEntries(
            Object.entries(initialAnswers).map(([id, answer]) => [
                Number(id),
                answer,
            ]),
        ),
    );
    const [currentIndex, setCurrentIndex] = useState(0);
    const [saveState, setSaveState] = useState<SaveState>('idle');
    const [submitting, setSubmitting] = useState(false);
    const [remaining, setRemaining] = useState<number | null>(null);
    const submittedRef = useRef(false);
    const answersRef = useRef(answers);
    answersRef.current = answers;
    const pendingSaveRef = useRef<{
        questionId: number;
        answer: AttemptAnswer;
        timeout: ReturnType<typeof setTimeout>;
    } | null>(null);

    const autosave = useHttp<{
        question_id: number;
        selected_option_ids: number[];
        text_answer: string | null;
    }>();

    const question = questions[currentIndex];
    const answeredCount = questions.filter((q) =>
        isAnswered(answers[q.id]),
    ).length;

    /**
     * @param finish Closes the confirm dialog once the request is over (it stays open when the submission fails).
     */
    function submit(finish?: () => void): void {
        if (submittedRef.current) {
            finish?.();

            return;
        }

        submittedRef.current = true;
        setSubmitting(true);

        // The submission carries every answer, so a debounced autosave is no longer needed.
        clearPendingSave();

        router.visit(submitAttempt(attempt.id), {
            data: { answers: answersRef.current },
            // Allow another try when the submission did not go through.
            onFinish: () => {
                submittedRef.current = false;
                setSubmitting(false);
                finish?.();
            },
        });
    }

    // Count down from the server's deadline, correcting for the local clock offset.
    useEffect(() => {
        if (!attempt.expires_at) {
            return;
        }

        const clockOffset = Date.now() - Date.parse(serverNow);
        const deadline = Date.parse(attempt.expires_at);

        const tick = (): void => {
            const left = deadline - (Date.now() - clockOffset);
            setRemaining(left);

            if (left <= 0) {
                submit();
            }
        };

        tick();
        const interval = setInterval(tick, 1000);

        return () => clearInterval(interval);
        // The deadline never changes during an attempt.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [attempt.expires_at, serverNow]);

    function clearPendingSave(): void {
        if (pendingSaveRef.current) {
            clearTimeout(pendingSaveRef.current.timeout);
            pendingSaveRef.current = null;
        }
    }

    /**
     * Updates the answer right away; with `debounce` (typing) the autosave waits until the student pauses.
     */
    function updateAnswer(
        questionId: number,
        answer: AttemptAnswer,
        { debounce = false }: { debounce?: boolean } = {},
    ): void {
        answersRef.current = { ...answersRef.current, [questionId]: answer };
        setAnswers((current) => ({ ...current, [questionId]: answer }));
        setSaveState('saving');

        const pending = pendingSaveRef.current;
        clearPendingSave();

        // Save a pending answer of another question now instead of dropping it.
        if (pending && pending.questionId !== questionId) {
            persistAnswer(pending.questionId, pending.answer);
        }

        if (debounce) {
            pendingSaveRef.current = {
                questionId,
                answer,
                timeout: setTimeout(() => {
                    pendingSaveRef.current = null;
                    persistAnswer(questionId, answer);
                }, 600),
            };

            return;
        }

        persistAnswer(questionId, answer);
    }

    function persistAnswer(questionId: number, answer: AttemptAnswer): void {
        autosave.transform(() => ({
            question_id: questionId,
            selected_option_ids: answer.selected_option_ids,
            text_answer: answer.text_answer,
        }));
        autosave
            .patch(saveAnswer.url(attempt.id), {
                onSuccess: () => setSaveState('saved'),
                onError: () => setSaveState('error'),
                onHttpException: () => {
                    setSaveState('error');

                    return false;
                },
                onNetworkError: () => {
                    setSaveState('error');

                    return false;
                },
            })
            .catch(() => setSaveState('error'));
    }

    if (!question) {
        return null;
    }

    const answer = answers[question.id] ?? emptyAnswer;
    const isRunningOut = remaining !== null && remaining < 60_000;

    return (
        <>
            <Head title={`Kuis - ${lesson.title}`} />

            <div className="flex min-h-svh flex-col bg-background">
                <header className="sticky top-0 z-10 flex h-14 items-center gap-3 border-b bg-background px-4">
                    <p className="min-w-0 flex-1 truncate text-sm font-semibold">
                        {lesson.title}
                        <span className="ml-2 font-normal text-muted-foreground">
                            Percobaan #{attempt.attempt_number}
                        </span>
                    </p>
                    {remaining !== null && (
                        <Badge
                            variant={isRunningOut ? 'destructive' : 'outline'}
                            className="tabular-nums"
                            aria-live="polite"
                        >
                            <Clock />
                            {formatRemaining(remaining)}
                        </Badge>
                    )}
                    <ConfirmDialog
                        trigger={<Button size="sm" disabled={submitting} />}
                        triggerLabel={
                            <>
                                <Send />
                                Kirim
                            </>
                        }
                        title="Kirim jawaban?"
                        description={
                            answeredCount < questions.length
                                ? `${questions.length - answeredCount} pertanyaan belum dijawab. Jawaban tidak dapat diubah setelah dikirim.`
                                : 'Jawaban tidak dapat diubah setelah dikirim.'
                        }
                        confirmLabel="Kirim"
                        destructive={false}
                        onConfirm={submit}
                    />
                </header>

                <main className="mx-auto grid w-full max-w-3xl gap-6 p-4 md:p-8">
                    <div className="grid gap-2">
                        <div className="flex justify-between text-xs text-muted-foreground">
                            <span>
                                Pertanyaan {currentIndex + 1} dari{' '}
                                {questions.length}
                            </span>
                            <span>
                                {saveState === 'saving' && 'Menyimpan...'}
                                {saveState === 'saved' && 'Tersimpan'}
                                {saveState === 'error' &&
                                    'Gagal menyimpan otomatis — jawaban Anda tetap akan terkirim saat dikumpulkan'}
                            </span>
                        </div>
                        <Progress
                            value={(answeredCount / questions.length) * 100}
                        />
                    </div>

                    <section className="grid gap-4 border p-4 md:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <p className="text-base whitespace-pre-line">
                                {question.body}
                            </p>
                            <Badge variant="secondary">
                                {question.points} poin
                            </Badge>
                        </div>

                        <QuestionInput
                            key={question.id}
                            question={question}
                            answer={answer}
                            onChange={(next, options) =>
                                updateAnswer(question.id, next, options)
                            }
                        />
                    </section>

                    <div className="flex items-center justify-between gap-2">
                        <Button
                            variant="outline"
                            disabled={currentIndex === 0}
                            onClick={() => setCurrentIndex((i) => i - 1)}
                        >
                            <ChevronLeft />
                            Sebelumnya
                        </Button>
                        <Button
                            variant="outline"
                            disabled={currentIndex === questions.length - 1}
                            onClick={() => setCurrentIndex((i) => i + 1)}
                        >
                            Berikutnya
                            <ChevronRight />
                        </Button>
                    </div>

                    <nav
                        aria-label="Navigasi pertanyaan"
                        className="flex flex-wrap gap-1"
                    >
                        {questions.map((item, index) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => setCurrentIndex(index)}
                                aria-current={
                                    index === currentIndex ? 'step' : undefined
                                }
                                aria-label={`Pertanyaan ${index + 1}${isAnswered(answers[item.id]) ? ', terjawab' : ''}`}
                                className={cn(
                                    'flex size-9 items-center justify-center border text-sm tabular-nums transition-colors',
                                    isAnswered(answers[item.id]) &&
                                        'border-primary bg-primary/10',
                                    index === currentIndex &&
                                        'ring-2 ring-primary ring-offset-1 ring-offset-background',
                                )}
                            >
                                {index + 1}
                            </button>
                        ))}
                    </nav>
                </main>
            </div>
        </>
    );
}

function isAnswered(answer: AttemptAnswer | undefined): boolean {
    return Boolean(
        answer &&
        (answer.selected_option_ids.length > 0 ||
            (answer.text_answer ?? '').trim() !== ''),
    );
}

function QuestionInput({
    question,
    answer,
    onChange,
}: {
    question: AttemptQuestion;
    answer: AttemptAnswer;
    onChange: (answer: AttemptAnswer, options?: { debounce?: boolean }) => void;
}) {
    if (question.type === 'short_answer') {
        return (
            <Field>
                <FieldLabel htmlFor={`answer-${question.id}`}>
                    Jawaban Anda
                </FieldLabel>
                <Input
                    id={`answer-${question.id}`}
                    value={answer.text_answer ?? ''}
                    maxLength={500}
                    placeholder="Ketik jawaban Anda..."
                    autoComplete="off"
                    onChange={(event) =>
                        onChange(
                            {
                                selected_option_ids: [],
                                text_answer: event.target.value,
                            },
                            { debounce: true },
                        )
                    }
                />
            </Field>
        );
    }

    if (question.type === 'multiple_choice') {
        return (
            <FieldSet>
                <FieldLegend variant="label" className="sr-only">
                    Pilihan jawaban
                </FieldLegend>
                <FieldDescription>Pilih semua jawaban yang benar.</FieldDescription>
                <FieldGroup data-slot="checkbox-group">
                    {question.options.map((option) => {
                        const checked = answer.selected_option_ids.includes(
                            option.id,
                        );
                        const id = `option-${option.id}`;

                        return (
                            <FieldLabel key={option.id} htmlFor={id}>
                                <Field orientation="horizontal">
                                    <Checkbox
                                        id={id}
                                        checked={checked}
                                        onCheckedChange={(value) =>
                                            onChange({
                                                selected_option_ids: value
                                                    ? [
                                                          ...answer.selected_option_ids,
                                                          option.id,
                                                      ]
                                                    : answer.selected_option_ids.filter(
                                                          (selected) =>
                                                              selected !==
                                                              option.id,
                                                      ),
                                                text_answer: null,
                                            })
                                        }
                                    />
                                    <FieldContent>
                                        <FieldTitle>{option.body}</FieldTitle>
                                    </FieldContent>
                                </Field>
                            </FieldLabel>
                        );
                    })}
                </FieldGroup>
            </FieldSet>
        );
    }

    return (
        <FieldSet>
            <FieldLegend variant="label" className="sr-only">
                Answer options
            </FieldLegend>
            <RadioGroup
                value={answer.selected_option_ids[0] ?? null}
                onValueChange={(value) =>
                    onChange({
                        selected_option_ids: [Number(value)],
                        text_answer: null,
                    })
                }
            >
                {question.options.map((option) => {
                    const id = `option-${option.id}`;

                    return (
                        <FieldLabel key={option.id} htmlFor={id}>
                            <Field orientation="horizontal">
                                <RadioGroupItem id={id} value={option.id} />
                                <FieldContent>
                                    <FieldTitle>{option.body}</FieldTitle>
                                </FieldContent>
                            </Field>
                        </FieldLabel>
                    );
                })}
            </RadioGroup>
        </FieldSet>
    );
}
