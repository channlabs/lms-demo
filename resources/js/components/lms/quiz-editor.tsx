import { Form, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    ListChecks,
    Lock,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    destroy as destroyQuestion,
    store as storeQuestion,
    update as updateQuestion,
} from '@/actions/App/Http/Controllers/Instructor/QuestionController';
import { update as updateQuiz } from '@/actions/App/Http/Controllers/Instructor/QuizController';
import { ConfirmDialog } from '@/components/lms/confirm-dialog';
import { EmptyState } from '@/components/lms/empty-state';
import { OptionSelect } from '@/components/lms/option-select';
import { SwitchField } from '@/components/lms/switch-field';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
    FieldLegend,
    FieldSet,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type { Option, Question, QuestionType, Quiz } from '@/types';

type QuizEditorProps = {
    quiz: Quiz;
    questionTypes: Option<QuestionType>[];
};

export function QuizEditor({ quiz, questionTypes }: QuizEditorProps) {
    const [editing, setEditing] = useState<Question | 'new' | null>(null);
    const questions = quiz.questions ?? [];
    const isLocked = quiz.has_attempts ?? false;
    const totalPoints = questions.reduce((sum, q) => sum + q.points, 0);

    return (
        <div className="grid gap-6">
            <QuizSettingsCard quiz={quiz} />

            <Card>
                <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-2">
                    <div className="grid gap-1">
                        <CardTitle className="flex items-center gap-2">
                            <ListChecks className="size-4" />
                            Questions ({questions.length})
                        </CardTitle>
                        <CardDescription>
                            Total {totalPoints}{' '}
                            {totalPoints === 1 ? 'point' : 'points'}. Grading is
                            automatic.
                        </CardDescription>
                    </div>
                    <Button
                        onClick={() => setEditing('new')}
                        disabled={isLocked}
                    >
                        <Plus />
                        Add question
                    </Button>
                </CardHeader>
                <CardContent className="grid gap-3">
                    {isLocked && (
                        <Alert>
                            <Lock />
                            <AlertDescription>
                                Peserta telah mengikuti kuis ini. Untuk menjaga
                                konsistensi nilai, pertanyaan tidak dapat
                                ditambah atau dihapus dan kunci jawaban tidak
                                dapat diubah. Teks pertanyaan dan penjelasan
                                masih dapat diedit.
                            </AlertDescription>
                        </Alert>
                    )}

                    {questions.length === 0 ? (
                        <EmptyState
                            icon={ListChecks}
                            title="No questions yet"
                            description="Add the first question for this quiz."
                            className="border"
                        />
                    ) : (
                        <ol className="grid gap-3">
                            {questions.map((question, index) => (
                                <li key={question.id} className="border p-3">
                                    <div className="flex items-start gap-2">
                                        <span className="text-sm font-semibold tabular-nums">
                                            {index + 1}.
                                        </span>
                                        <div className="grid min-w-0 flex-1 gap-2">
                                            <p className="text-sm whitespace-pre-line">
                                                {question.body}
                                            </p>
                                            <div className="flex flex-wrap gap-1">
                                                <Badge variant="outline">
                                                    {question.type_label}
                                                </Badge>
                                                <Badge variant="secondary">
                                                    {question.points}{' '}
                                                    {question.points === 1
                                                        ? 'point'
                                                        : 'points'}
                                                </Badge>
                                            </div>
                                            <ul className="grid gap-1 text-sm">
                                                {(question.options ?? []).map(
                                                    (option) => (
                                                        <li
                                                            key={option.id}
                                                            className={cn(
                                                                'flex items-center gap-2',
                                                                option.is_correct
                                                                    ? 'font-medium'
                                                                    : 'text-muted-foreground',
                                                            )}
                                                        >
                                                            {option.is_correct ? (
                                                                <CheckCircle2 className="size-4 text-primary" />
                                                            ) : (
                                                                <X className="size-4" />
                                                            )}
                                                            {option.body}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        </div>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label="Edit question"
                                            onClick={() => setEditing(question)}
                                        >
                                            <Pencil />
                                        </Button>
                                        {!isLocked && (
                                            <ConfirmDialog
                                                trigger={
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label="Delete question"
                                                    />
                                                }
                                                triggerLabel={<Trash2 />}
                                                title="Delete question?"
                                                description="The question and its options will be permanently deleted."
                                                confirmLabel="Delete"
                                                onConfirm={(finish) =>
                                                    router.visit(
                                                        destroyQuestion(
                                                            question,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                            onFinish: finish,
                                                        },
                                                    )
                                                }
                                            />
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ol>
                    )}
                </CardContent>
            </Card>

            {editing !== null && (
                <QuestionFormDialog
                    key={editing === 'new' ? 'new' : editing.id}
                    quiz={quiz}
                    question={editing === 'new' ? null : editing}
                    questionTypes={questionTypes}
                    isLocked={isLocked}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function QuizSettingsCard({ quiz }: { quiz: Quiz }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Pengaturan kuis</CardTitle>
                <CardDescription>
                    Nilai peserta adalah skor percobaan tertinggi mereka.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    {...updateQuiz.form(quiz)}
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <FieldGroup>
                            <Field
                                data-invalid={
                                    Boolean(errors.instructions) || undefined
                                }
                            >
                                <FieldLabel htmlFor="instructions">
                                    Instructions
                                </FieldLabel>
                                <Textarea
                                    id="instructions"
                                    name="instructions"
                                    defaultValue={quiz.instructions ?? ''}
                                    rows={3}
                                    placeholder="e.g. Work honestly. The timer starts once you press Start."
                                    aria-invalid={
                                        Boolean(errors.instructions) ||
                                        undefined
                                    }
                                />
                                <FieldError>{errors.instructions}</FieldError>
                            </Field>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Field
                                    data-invalid={
                                        Boolean(errors.time_limit_minutes) ||
                                        undefined
                                    }
                                >
                                    <FieldLabel htmlFor="time_limit_minutes">
                                        Time limit (minutes)
                                    </FieldLabel>
                                    <Input
                                        id="time_limit_minutes"
                                        name="time_limit_minutes"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            quiz.time_limit_minutes ?? ''
                                        }
                                        placeholder="No limit"
                                        aria-invalid={
                                            Boolean(
                                                errors.time_limit_minutes,
                                            ) || undefined
                                        }
                                    />
                                    <FieldError>
                                        {errors.time_limit_minutes}
                                    </FieldError>
                                </Field>
                                <Field
                                    data-invalid={
                                        Boolean(errors.max_attempts) ||
                                        undefined
                                    }
                                >
                                    <FieldLabel htmlFor="max_attempts">
                                        Max. attempts
                                    </FieldLabel>
                                    <Input
                                        id="max_attempts"
                                        name="max_attempts"
                                        type="number"
                                        min={1}
                                        defaultValue={quiz.max_attempts ?? ''}
                                        placeholder="Unlimited"
                                        aria-invalid={
                                            Boolean(errors.max_attempts) ||
                                            undefined
                                        }
                                    />
                                    <FieldError>
                                        {errors.max_attempts}
                                    </FieldError>
                                </Field>
                                <Field
                                    data-invalid={
                                        Boolean(errors.passing_score) ||
                                        undefined
                                    }
                                >
                                    <FieldLabel htmlFor="passing_score">
                                        Passing score (%)
                                    </FieldLabel>
                                    <Input
                                        id="passing_score"
                                        name="passing_score"
                                        type="number"
                                        min={0}
                                        max={100}
                                        required
                                        defaultValue={quiz.passing_score}
                                        placeholder="e.g. 70"
                                        aria-invalid={
                                            Boolean(errors.passing_score) ||
                                            undefined
                                        }
                                    />
                                    <FieldError>
                                        {errors.passing_score}
                                    </FieldError>
                                </Field>
                            </div>
                            <div className="grid gap-3 md:grid-cols-3">
                                <SwitchField
                                    id="is_required"
                                    name="is_required"
                                    label="Required to pass"
                                    description="The course is only completed once this quiz is passed."
                                    defaultChecked={quiz.is_required}
                                />
                                <SwitchField
                                    id="shuffle_questions"
                                    name="shuffle_questions"
                                    label="Shuffle questions"
                                    description="Question order differs on each attempt."
                                    defaultChecked={quiz.shuffle_questions}
                                />
                                <SwitchField
                                    id="show_answers"
                                    name="show_answers"
                                    label="Show explanations"
                                    description="The answer key is shown after submitting."
                                    defaultChecked={quiz.show_answers}
                                />
                            </div>
                            <Field orientation="horizontal">
                                <Button type="submit" disabled={processing}>
                                    Save settings
                                </Button>
                            </Field>
                        </FieldGroup>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

type OptionDraft = { body: string; is_correct: boolean };

type QuestionFormData = {
    type: QuestionType;
    body: string;
    explanation: string;
    points: number;
    options: OptionDraft[];
};

const TRUE_FALSE_OPTIONS: OptionDraft[] = [
    { body: 'True', is_correct: true },
    { body: 'False', is_correct: false },
];

function defaultOptionsFor(type: QuestionType): OptionDraft[] {
    switch (type) {
        case 'true_false':
            return TRUE_FALSE_OPTIONS;
        case 'short_answer':
            return [{ body: '', is_correct: true }];
        default:
            return [
                { body: '', is_correct: true },
                { body: '', is_correct: false },
            ];
    }
}

function QuestionFormDialog({
    quiz,
    question,
    questionTypes,
    isLocked,
    onClose,
}: {
    quiz: Quiz;
    question: Question | null;
    questionTypes: Option<QuestionType>[];
    isLocked: boolean;
    onClose: () => void;
}) {
    const form = useForm<QuestionFormData>({
        type: question?.type ?? 'single_choice',
        body: question?.body ?? '',
        explanation: question?.explanation ?? '',
        points: question?.points ?? 1,
        options:
            question?.options?.map(({ body, is_correct }) => ({
                body,
                is_correct,
            })) ?? defaultOptionsFor('single_choice'),
    });
    const { data, setData, errors, processing } = form;
    const optionErrors = errors as Record<string, string | undefined>;

    function changeType(type: QuestionType): void {
        setData((current) => ({
            ...current,
            type,
            options: defaultOptionsFor(type),
        }));
    }

    function updateOption(index: number, patch: Partial<OptionDraft>): void {
        setData(
            'options',
            data.options.map((option, i) => {
                if (i === index) {
                    return { ...option, ...patch };
                }

                // Single answer types keep exactly one correct option.
                if (
                    patch.is_correct &&
                    (data.type === 'single_choice' ||
                        data.type === 'true_false')
                ) {
                    return { ...option, is_correct: false };
                }

                return option;
            }),
        );
    }

    function submit(event: React.FormEvent): void {
        event.preventDefault();

        form.submit(question ? updateQuestion(question) : storeQuestion(quiz), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    const canEditKey = !isLocked;
    const usesCorrectToggle = data.type !== 'short_answer';
    const canAddOptions =
        canEditKey && data.type !== 'true_false' && data.options.length < 10;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {question ? 'Edit question' : 'Add question'}
                    </DialogTitle>
                    <DialogDescription>
                        {data.type === 'short_answer'
                            ? 'Enter every accepted answer. Matching is case-insensitive.'
                            : 'Mark the options that are correct answers.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-6">
                    <FieldGroup>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field
                                className="sm:col-span-2"
                                data-invalid={Boolean(errors.type) || undefined}
                            >
                                <FieldLabel htmlFor="question-type">
                                    Question type
                                </FieldLabel>
                                {canEditKey ? (
                                    <OptionSelect
                                        id="question-type"
                                        options={questionTypes}
                                        placeholder="Select a question type"
                                        value={data.type}
                                        onValueChange={(value) =>
                                            value &&
                                            changeType(value as QuestionType)
                                        }
                                    />
                                ) : (
                                    <Input
                                        id="question-type"
                                        value={question?.type_label ?? ''}
                                        disabled
                                    />
                                )}
                                <FieldError>{errors.type}</FieldError>
                            </Field>
                            <Field
                                data-invalid={
                                    Boolean(errors.points) || undefined
                                }
                            >
                                <FieldLabel htmlFor="question-points">
                                    Points
                                </FieldLabel>
                                <Input
                                    id="question-points"
                                    type="number"
                                    min={1}
                                    max={100}
                                    value={data.points}
                                    placeholder="e.g. 1"
                                    disabled={!canEditKey}
                                    aria-invalid={
                                        Boolean(errors.points) || undefined
                                    }
                                    onChange={(event) =>
                                        setData(
                                            'points',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                                <FieldError>{errors.points}</FieldError>
                            </Field>
                        </div>

                        <Field data-invalid={Boolean(errors.body) || undefined}>
                            <FieldLabel htmlFor="question-body">
                                Question
                            </FieldLabel>
                            <Textarea
                                id="question-body"
                                value={data.body}
                                onChange={(event) =>
                                    setData('body', event.target.value)
                                }
                                rows={3}
                                placeholder="Write the question..."
                                required
                                aria-invalid={Boolean(errors.body) || undefined}
                            />
                            <FieldError>{errors.body}</FieldError>
                        </Field>

                        <FieldSet>
                            <FieldLegend variant="label">
                                {data.type === 'short_answer'
                                    ? 'Accepted answers'
                                    : 'Answer options'}
                            </FieldLegend>
                            <FieldGroup className="gap-3">
                                {data.options.map((option, index) => (
                                    <Field
                                        key={index}
                                        data-invalid={
                                            Boolean(
                                                optionErrors[
                                                    `options.${index}.body`
                                                ],
                                            ) || undefined
                                        }
                                    >
                                        <div className="flex items-center gap-2">
                                            {usesCorrectToggle && (
                                                <Checkbox
                                                    checked={option.is_correct}
                                                    disabled={!canEditKey}
                                                    aria-label={`Option ${index + 1} is correct`}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        updateOption(index, {
                                                            is_correct:
                                                                checked ===
                                                                true,
                                                        })
                                                    }
                                                />
                                            )}
                                            <Input
                                                value={option.body}
                                                disabled={
                                                    !canEditKey ||
                                                    data.type === 'true_false'
                                                }
                                                aria-label={`Option ${index + 1}`}
                                                aria-invalid={
                                                    Boolean(
                                                        optionErrors[
                                                            `options.${index}.body`
                                                        ],
                                                    ) || undefined
                                                }
                                                placeholder={`Option ${index + 1}`}
                                                onChange={(event) =>
                                                    updateOption(index, {
                                                        body: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                            {canAddOptions &&
                                                data.options.length > 1 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={`Remove option ${index + 1}`}
                                                        onClick={() =>
                                                            setData(
                                                                'options',
                                                                data.options.filter(
                                                                    (_, i) =>
                                                                        i !==
                                                                        index,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <X />
                                                    </Button>
                                                )}
                                        </div>
                                        <FieldError>
                                            {
                                                optionErrors[
                                                    `options.${index}.body`
                                                ]
                                            }
                                        </FieldError>
                                    </Field>
                                ))}
                            </FieldGroup>
                            {canAddOptions && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="w-fit"
                                    onClick={() =>
                                        setData('options', [
                                            ...data.options,
                                            {
                                                body: '',
                                                is_correct:
                                                    data.type ===
                                                    'short_answer',
                                            },
                                        ])
                                    }
                                >
                                    <Plus />
                                    Add{' '}
                                    {data.type === 'short_answer'
                                        ? 'answer'
                                        : 'option'}
                                </Button>
                            )}
                            <FieldError>{errors.options}</FieldError>
                        </FieldSet>

                        <Field
                            data-invalid={
                                Boolean(errors.explanation) || undefined
                            }
                        >
                            <FieldLabel htmlFor="question-explanation">
                                Explanation (optional)
                            </FieldLabel>
                            <Textarea
                                id="question-explanation"
                                value={data.explanation}
                                onChange={(event) =>
                                    setData('explanation', event.target.value)
                                }
                                rows={2}
                                placeholder="Explain the correct answer..."
                                aria-invalid={
                                    Boolean(errors.explanation) || undefined
                                }
                            />
                            <FieldError>{errors.explanation}</FieldError>
                        </Field>
                    </FieldGroup>

                    <DialogFooter>
                        <DialogClose render={<Button variant="outline" />}>
                            Cancel
                        </DialogClose>
                        <Button type="submit" disabled={processing}>
                            Save question
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
